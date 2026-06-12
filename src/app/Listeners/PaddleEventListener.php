<?php

namespace App\Listeners;

use App\Models\PaddleWebhookEvent;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Events\SubscriptionUpdated;
use Laravel\Paddle\Events\SubscriptionCanceled;
use Laravel\Paddle\Events\SubscriptionPaused;
use Laravel\Paddle\Events\SubscriptionResumed;
use Laravel\Paddle\Events\TransactionCompleted;
use Laravel\Paddle\Events\TransactionPaymentFailed;
use Laravel\Paddle\Events\TransactionUpdated;

/**
 * PaddleEventListener
 *
 * Handles all Paddle Billing webhook events via Cashier Paddle's event system.
 * Every handler:
 * - Checks idempotency via PaddleWebhookEvent model
 * - Wraps DB writes in transactions
 * - Logs to 'paddle' channel with before/after values
 * - Resolves Plan from Paddle price ID via Plan::findByPaddlePriceId()
 */
class PaddleEventListener
{
    /**
     * Handle subscription.created event.
     * Sets the user's subscription_tier, subscription_status, and current_plan_id.
     */
    public function handleSubscriptionCreated(SubscriptionCreated $event): void
    {
        $subscription = $event->subscription;
        $eventId = $event->payload['event_id'] ?? ('sub_created_' . $subscription->paddle_id);

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        $user = $subscription->billable;
        if (!$user) {
            Log::channel('paddle')->warning('SubscriptionCreated: No billable user found', [
                'paddle_id' => $subscription->paddle_id,
            ]);
            return;
        }

        $priceId = $subscription->price_id ?? $event->payload['data']['items'][0]['price']['id'] ?? null;
        $plan = Plan::findByPaddlePriceId($priceId);

        $before = [
            'subscription_tier' => $user->subscription_tier,
            'subscription_status' => $user->subscription_status,
            'current_plan_id' => $user->current_plan_id,
        ];

        DB::transaction(function () use ($user, $plan, $subscription, $eventId, $event) {
            $user->update([
                'subscription_tier' => $plan?->slug ?? 'free',
                'subscription_status' => $subscription->status,
                'current_plan_id' => $plan?->id,
                'subscription_ends_at' => $subscription->ends_at,
            ]);

            PaddleWebhookEvent::recordAndMark($eventId, 'subscription.created', $event->payload);
        });

        Log::channel('paddle')->info('SubscriptionCreated processed', [
            'user_id' => $user->id,
            'plan' => $plan?->slug,
            'status' => $subscription->status,
            'before' => $before,
            'after' => [
                'subscription_tier' => $plan?->slug ?? 'free',
                'subscription_status' => $subscription->status,
                'current_plan_id' => $plan?->id,
            ],
        ]);
    }

    /**
     * Handle subscription.updated event.
     * Handles plan swaps, status changes (active, past_due, trialing), and proration.
     */
    public function handleSubscriptionUpdated(SubscriptionUpdated $event): void
    {
        $subscription = $event->subscription;
        $eventId = $event->payload['event_id'] ?? ('sub_updated_' . $subscription->paddle_id . '_' . now()->timestamp);

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        $user = $subscription->billable;
        if (!$user) {
            Log::channel('paddle')->warning('SubscriptionUpdated: No billable user found', [
                'paddle_id' => $subscription->paddle_id,
            ]);
            return;
        }

        $priceId = $subscription->price_id ?? $event->payload['data']['items'][0]['price']['id'] ?? null;
        $plan = Plan::findByPaddlePriceId($priceId);

        $before = [
            'subscription_tier' => $user->subscription_tier,
            'subscription_status' => $user->subscription_status,
            'current_plan_id' => $user->current_plan_id,
        ];

        DB::transaction(function () use ($user, $plan, $subscription, $eventId, $event) {
            $updates = [
                'subscription_status' => $subscription->status,
                'subscription_ends_at' => $subscription->ends_at,
            ];

            // Only update plan if we resolved one (prevents clearing on status-only updates)
            if ($plan) {
                $updates['subscription_tier'] = $plan->slug;
                $updates['current_plan_id'] = $plan->id;
            }

            $user->update($updates);

            PaddleWebhookEvent::recordAndMark($eventId, 'subscription.updated', $event->payload);
        });

        Log::channel('paddle')->info('SubscriptionUpdated processed', [
            'user_id' => $user->id,
            'plan' => $plan?->slug,
            'status' => $subscription->status,
            'before' => $before,
            'after' => [
                'subscription_tier' => $user->fresh()->subscription_tier,
                'subscription_status' => $subscription->status,
                'current_plan_id' => $user->fresh()->current_plan_id,
            ],
        ]);
    }

    /**
     * Handle subscription.canceled event.
     * Honors cancellation at period end — access continues until ends_at.
     */
    public function handleSubscriptionCanceled(SubscriptionCanceled $event): void
    {
        $subscription = $event->subscription;
        $eventId = $event->payload['event_id'] ?? ('sub_canceled_' . $subscription->paddle_id);

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        $user = $subscription->billable;
        if (!$user) {
            return;
        }

        $before = [
            'subscription_tier' => $user->subscription_tier,
            'subscription_status' => $user->subscription_status,
        ];

        DB::transaction(function () use ($user, $subscription, $eventId, $event) {
            // Keep access until period end
            $user->update([
                'subscription_status' => 'canceled',
                'subscription_ends_at' => $subscription->ends_at,
            ]);

            PaddleWebhookEvent::recordAndMark($eventId, 'subscription.canceled', $event->payload);
        });

        Log::channel('paddle')->info('SubscriptionCanceled processed', [
            'user_id' => $user->id,
            'ends_at' => $subscription->ends_at,
            'before' => $before,
            'after' => [
                'subscription_status' => 'canceled',
                'subscription_ends_at' => $subscription->ends_at,
            ],
        ]);
    }

    /**
     * Handle subscription.paused event.
     */
    public function handleSubscriptionPaused(SubscriptionPaused $event): void
    {
        $subscription = $event->subscription;
        $eventId = $event->payload['event_id'] ?? ('sub_paused_' . $subscription->paddle_id);

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        $user = $subscription->billable;
        if (!$user) {
            return;
        }

        $before = ['subscription_status' => $user->subscription_status];

        DB::transaction(function () use ($user, $subscription, $eventId, $event) {
            $user->update([
                'subscription_status' => 'paused',
                'subscription_ends_at' => $subscription->ends_at,
            ]);

            PaddleWebhookEvent::recordAndMark($eventId, 'subscription.paused', $event->payload);
        });

        Log::channel('paddle')->info('SubscriptionPaused processed', [
            'user_id' => $user->id,
            'before' => $before,
            'after' => ['subscription_status' => 'paused'],
        ]);
    }

    /**
     * Handle subscription.resumed event.
     */
    public function handleSubscriptionResumed(SubscriptionResumed $event): void
    {
        $subscription = $event->subscription;
        $eventId = $event->payload['event_id'] ?? ('sub_resumed_' . $subscription->paddle_id);

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        $user = $subscription->billable;
        if (!$user) {
            return;
        }

        $priceId = $subscription->price_id ?? null;
        $plan = Plan::findByPaddlePriceId($priceId);

        $before = ['subscription_status' => $user->subscription_status];

        DB::transaction(function () use ($user, $plan, $subscription, $eventId, $event) {
            $user->update([
                'subscription_tier' => $plan?->slug ?? $user->subscription_tier,
                'subscription_status' => 'active',
                'current_plan_id' => $plan?->id ?? $user->current_plan_id,
                'subscription_ends_at' => null,
            ]);

            PaddleWebhookEvent::recordAndMark($eventId, 'subscription.resumed', $event->payload);
        });

        Log::channel('paddle')->info('SubscriptionResumed processed', [
            'user_id' => $user->id,
            'before' => $before,
            'after' => ['subscription_status' => 'active'],
        ]);
    }

    /**
     * Handle transaction.completed event.
     * Logs successful payment for audit trail.
     */
    public function handleTransactionCompleted(TransactionCompleted $event): void
    {
        $eventId = $event->payload['event_id'] ?? ('txn_completed_' . ($event->payload['data']['id'] ?? now()->timestamp));

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        DB::transaction(function () use ($eventId, $event) {
            PaddleWebhookEvent::recordAndMark($eventId, 'transaction.completed', $event->payload);
        });

        Log::channel('paddle')->info('TransactionCompleted processed', [
            'transaction_id' => $event->payload['data']['id'] ?? 'unknown',
        ]);

        activity('revenue')
            ->withProperties(['transaction_id' => $event->payload['data']['id'] ?? null])
            ->log('paddle_transaction_completed');
    }

    /**
     * Handle transaction.payment_failed event.
     * Sets subscription_status to past_due, triggering grace period tracking.
     */
    public function handleTransactionPaymentFailed(TransactionPaymentFailed $event): void
    {
        $eventId = $event->payload['event_id'] ?? ('txn_failed_' . ($event->payload['data']['id'] ?? now()->timestamp));

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        $subscriptionId = $event->payload['data']['subscription_id'] ?? null;
        if (!$subscriptionId) {
            PaddleWebhookEvent::recordAndMark($eventId, 'transaction.payment_failed', $event->payload);
            return;
        }

        $subscription = \App\Models\Subscription::where('paddle_id', $subscriptionId)->first();
        $user = $subscription?->billable;

        if (!$user) {
            PaddleWebhookEvent::recordAndMark($eventId, 'transaction.payment_failed', $event->payload);
            return;
        }

        $before = ['subscription_status' => $user->subscription_status];

        DB::transaction(function () use ($user, $eventId, $event) {
            $user->update([
                'subscription_status' => 'past_due',
            ]);

            PaddleWebhookEvent::recordAndMark($eventId, 'transaction.payment_failed', $event->payload);
        });

        Log::channel('paddle')->warning('TransactionPaymentFailed processed', [
            'user_id' => $user->id,
            'before' => $before,
            'after' => ['subscription_status' => 'past_due'],
        ]);
    }

    /**
     * Handle transaction.updated event.
     */
    public function handleTransactionUpdated(TransactionUpdated $event): void
    {
        $eventId = $event->payload['event_id'] ?? ('txn_updated_' . ($event->payload['data']['id'] ?? now()->timestamp));

        if (PaddleWebhookEvent::isProcessed($eventId)) {
            return;
        }

        DB::transaction(function () use ($eventId, $event) {
            PaddleWebhookEvent::recordAndMark($eventId, 'transaction.updated', $event->payload);
        });

        Log::channel('paddle')->info('TransactionUpdated processed', [
            'transaction_id' => $event->payload['data']['id'] ?? 'unknown',
        ]);
    }

    /**
     * Register this listener's event handlers.
     * Called from AppServiceProvider::boot().
     *
     * @return array<string, string>
     */
    public function subscribe($events): array
    {
        return [
            SubscriptionCreated::class => 'handleSubscriptionCreated',
            SubscriptionUpdated::class => 'handleSubscriptionUpdated',
            SubscriptionCanceled::class => 'handleSubscriptionCanceled',
            SubscriptionPaused::class => 'handleSubscriptionPaused',
            SubscriptionResumed::class => 'handleSubscriptionResumed',
            TransactionCompleted::class => 'handleTransactionCompleted',
            TransactionPaymentFailed::class => 'handleTransactionPaymentFailed',
            TransactionUpdated::class => 'handleTransactionUpdated',
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    private string $webhookSecret;
    private array $handledEvents = [
        'customer.subscription.created',
        'customer.subscription.updated',
        'customer.subscription.deleted',
        'invoice.payment_succeeded',
        'invoice.payment_failed',
        'checkout.session.completed',
    ];

    public function __construct()
    {
        $this->webhookSecret = config('voicra.stripe.webhook_secret', '');
    }

    public function __invoke(Request $request): JsonResponse
    {
        if (empty($this->webhookSecret)) {
            return response()->json(['error' => 'Configuration error'], 500);
        }

        $signature = $request->header('Stripe-Signature');
        if (empty($signature)) {
            return response()->json(['error' => 'Missing signature'], 400);
        }

        $payload = $request->getContent();

        try {
            $event = Webhook::constructEvent($payload, $signature, $this->webhookSecret, 300);
        } catch (SignatureVerificationException $e) {
            Log::error('StripeWebhook: Invalid signature', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid signature'], 400);
        } catch (\Exception $e) {
            Log::error('StripeWebhook: Payload parse failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        $eventId = $event->id;
        $eventType = $event->type;

        if (!in_array($eventType, $this->handledEvents, true)) {
            return response()->json(['message' => 'Ignored']);
        }

        $existingEvent = StripeEvent::where('stripe_event_id', $eventId)->first();
        if ($existingEvent && $existingEvent->processed_at !== null) {
            return response()->json(['message' => 'Already processed']);
        }

        $stripeEvent = StripeEvent::firstOrCreate(
            ['stripe_event_id' => $eventId],
            ['type' => $eventType, 'payload' => $event->toArray()]
        );

        try {
            DB::transaction(function () use ($event, $eventType, $stripeEvent) {
                $this->processEvent($event, $eventType);
                $stripeEvent->update(['processed_at' => now()]);
            });
            return response()->json(['message' => 'Processed']);
        } catch (\Exception $e) {
            Log::error('StripeWebhook: Processing failed', [
                'event_id' => $eventId,
                'type' => $eventType,
                'error' => $e->getMessage(),
            ]);
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    private function processEvent($event, string $type): void
    {
        match ($type) {
            'customer.subscription.created', 'customer.subscription.updated' => $this->handleSubscription($event),
            'customer.subscription.deleted' => $this->handleSubscriptionCanceled($event),
            'invoice.payment_succeeded' => $this->handlePaymentSucceeded($event),
            'invoice.payment_failed' => $this->handlePaymentFailed($event),
            'checkout.session.completed' => $this->handleCheckoutCompleted($event),
            default => null,
        };
    }

    private function handleSubscription($event): void
    {
        $object = $event->data->object;
        $customerId = $object->customer;
        $user = User::where('stripe_id', $customerId)->first();

        if (!$user) {
            Log::warning('StripeWebhook: User not found', ['customer' => $customerId]);
            return;
        }

        $stripePriceId = $object->items->data[0]->price->id ?? null;
        $plan = $this->findPlanByPriceId($stripePriceId);

        Subscription::updateOrCreate(
            ['stripe_id' => $object->id],
            [
                'user_id' => $user->id,
                'plan_id' => $plan?->id,
                'plan_name' => $plan?->display_name ?? 'Unknown',
                'stripe_status' => $object->status,
                'stripe_price' => $stripePriceId,
                'billing_cycle' => $object->items->data[0]->price->recurring->interval ?? 'month',
                'current_period_start' => $this->parseTs($object->current_period_start),
                'current_period_end' => $this->parseTs($object->current_period_end),
                'amount' => (($object->items->data[0]->price->unit_amount ?? 0) / 100),
                'currency' => $object->currency ?? 'usd',
                'auto_renew' => !$object->cancel_at_period_end,
            ]
        );

        $user->update(['subscription_tier' => $plan?->slug ?? 'free']);

        Log::info('StripeWebhook: Subscription updated', ['user_id' => $user->id, 'plan' => $plan?->slug]);
    }

    private function handleSubscriptionCanceled($event): void
    {
        $object = $event->data->object;
        $subscription = Subscription::where('stripe_id', $object->id)->first();

        if ($subscription) {
            $subscription->update(['stripe_status' => 'canceled', 'auto_renew' => false]);
            $subscription->user?->update(['subscription_tier' => 'free']);
        }
    }

    private function handlePaymentSucceeded($event): void
    {
        $object = $event->data->object;
        $user = User::where('stripe_id', $object->customer)->first();
        if ($user) {
            $user->update(['free_access' => false]);
        }
        activity('revenue')->withProperties(['invoice_id' => $object->id])->log('invoice_paid');
    }

    private function handlePaymentFailed($event): void
    {
        $object = $event->data->object;
        Subscription::whereHas('user', fn($q) => $q->where('stripe_id', $object->customer))
            ->active()
            ->update(['stripe_status' => 'past_due']);
    }

    private function handleCheckoutCompleted($event): void
    {
        Log::info('StripeWebhook: Checkout completed', ['session_id' => $event->data->object->id]);
    }

    private function findPlanByPriceId(?string $priceId): ?Plan
    {
        if (!$priceId) return null;
        $map = [
            config('voicra.stripe.remembrance_monthly_price_id') => 'remembrance',
            config('voicra.stripe.eternal_monthly_price_id') => 'eternal',
        ];
        $slug = $map[$priceId] ?? null;
        return $slug ? Plan::where('slug', $slug)->first() : null;
    }

    private function parseTs($ts): ?\Carbon\Carbon
    {
        return $ts ? now()->createFromTimestamp((int) $ts) : null;
    }
}

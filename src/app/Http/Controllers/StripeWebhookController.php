<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class StripeWebhookController extends Controller
{
    private const HANDLED_EVENTS = [
        'customer.subscription.created',
        'customer.subscription.updated',
        'customer.subscription.deleted',
        'invoice.payment_succeeded',
        'invoice.payment_failed',
        'customer.updated',
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->all();
        $eventId = (string) Arr::get($payload, 'id');
        $type = (string) Arr::get($payload, 'type');

        if ($eventId === '' || $type === '') {
            return response()->json(['message' => 'Malformed Stripe event'], 422);
        }

        if (! in_array($type, self::HANDLED_EVENTS, true)) {
            return response()->json(['message' => 'Ignored']);
        }

        $event = StripeEvent::firstOrCreate(
            ['stripe_event_id' => $eventId],
            ['type' => $type, 'payload' => $payload],
        );

        if ($event->processed_at !== null) {
            return response()->json(['message' => 'Already processed']);
        }

        DB::transaction(function () use ($event, $type, $payload): void {
            match ($type) {
                'customer.subscription.created',
                'customer.subscription.updated' => $this->upsertSubscription($payload),
                'customer.subscription.deleted' => $this->cancelSubscription($payload),
                'invoice.payment_succeeded',
                'invoice.payment_failed' => $this->recordInvoiceEvent($payload, $type),
                'customer.updated' => $this->syncCustomer($payload),
                default => null,
            };

            $event->forceFill(['processed_at' => now()])->save();
        });

        return response()->json(['message' => 'Processed']);
    }

    private function upsertSubscription(array $payload): void
    {
        $object = Arr::get($payload, 'data.object', []);
        $customer = Arr::get($object, 'customer');
        $stripePrice = Arr::get($object, 'items.data.0.price.id');
        $amount = ((int) Arr::get($object, 'items.data.0.price.unit_amount', 0)) / 100;
        $interval = Arr::get($object, 'items.data.0.price.recurring.interval');
        $user = User::where('stripe_id', $customer)->first();

        if (! $user) {
            return;
        }

        $plan = Plan::where('monthly_price_usd', $amount)->orWhere('annual_price_usd', $amount)->first();

        Subscription::updateOrCreate(
            ['stripe_id' => Arr::get($object, 'id')],
            [
                'user_id' => $user->id,
                'plan_id' => $plan?->id,
                'plan_name' => $plan?->display_name,
                'type' => 'default',
                'stripe_status' => Arr::get($object, 'status', 'active'),
                'stripe_price' => $stripePrice,
                'billing_cycle' => $interval,
                'current_period_start' => $this->fromStripeTimestamp(Arr::get($object, 'current_period_start')),
                'current_period_end' => $this->fromStripeTimestamp(Arr::get($object, 'current_period_end')),
                'amount' => $amount,
                'currency' => Arr::get($object, 'currency', 'usd'),
                'auto_renew' => ! (bool) Arr::get($object, 'cancel_at_period_end', false),
                'quantity' => Arr::get($object, 'quantity', 1),
                'trial_ends_at' => $this->fromStripeTimestamp(Arr::get($object, 'trial_end')),
                'ends_at' => $this->fromStripeTimestamp(Arr::get($object, 'ended_at')),
            ],
        );
    }

    private function cancelSubscription(array $payload): void
    {
        $object = Arr::get($payload, 'data.object', []);

        Subscription::where('stripe_id', Arr::get($object, 'id'))->update([
            'stripe_status' => 'cancelled',
            'auto_renew' => false,
            'ends_at' => $this->fromStripeTimestamp(Arr::get($object, 'ended_at')) ?? now(),
        ]);
    }

    private function syncCustomer(array $payload): void
    {
        $object = Arr::get($payload, 'data.object', []);
        $email = Arr::get($object, 'email');

        if ($email) {
            User::where('stripe_id', Arr::get($object, 'id'))->update(['email' => $email]);
        }
    }

    private function recordInvoiceEvent(array $payload, string $type): void
    {
        activity('revenue')
            ->withProperties([
                'stripe_invoice_id' => Arr::get($payload, 'data.object.id'),
                'stripe_customer_id' => Arr::get($payload, 'data.object.customer'),
                'event_type' => $type,
            ])
            ->log($type === 'invoice.payment_succeeded' ? 'invoice_paid' : 'invoice_payment_failed');
    }

    private function fromStripeTimestamp(mixed $timestamp): ?\Illuminate\Support\Carbon
    {
        return $timestamp ? now()->createFromTimestamp((int) $timestamp) : null;
    }
}

<?php

namespace App\Models;

use Laravel\Paddle\Subscription as CashierSubscription;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

/**
 * Subscription model extending Paddle Cashier's Subscription.
 *
 * Paddle Cashier uses: paddle_id, status, price_id, trial_ends_at, paused_at, ends_at
 * (vs Stripe's stripe_id, stripe_status, stripe_price)
 */
class Subscription extends CashierSubscription
{
    use LogsActivity;

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Resolve the Plan from this subscription's Paddle price ID.
     */
    public function resolvedPlan(): ?Plan
    {
        return Plan::findByPaddlePriceId($this->price_id);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('revenue');
    }
}

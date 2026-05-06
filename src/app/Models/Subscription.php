<?php

namespace App\Models;

use Laravel\Cashier\Subscription as CashierSubscription;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Subscription extends CashierSubscription
{
    use LogsActivity;

    protected $fillable = [
        'user_id',
        'plan_id',
        'plan_name',
        'type',
        'stripe_id',
        'stripe_status',
        'stripe_price',
        'billing_cycle',
        'current_period_start',
        'current_period_end',
        'amount',
        'currency',
        'auto_renew',
        'quantity',
        'trial_ends_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'amount' => 'decimal:2',
            'auto_renew' => 'boolean',
        ]);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('revenue');
    }
}

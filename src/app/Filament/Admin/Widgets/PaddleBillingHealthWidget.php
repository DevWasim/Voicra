<?php

namespace App\Filament\Admin\Widgets;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * PaddleBillingHealthWidget
 *
 * Dashboard widget showing key billing health metrics.
 * All data comes from webhook-confirmed database state.
 */
class PaddleBillingHealthWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected function getPollingInterval(): ?string
    {
        return '30s';
    }

    protected function getStats(): array
    {
        $activeCount = $this->countByStatus(['active']);
        $trialingCount = $this->countByStatus(['trialing']);
        $pastDueCount = $this->countByStatus(['past_due']);
        $mrr = $this->calculateMrr();

        return [
            Stat::make('Active Subscribers', $activeCount)
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->description('Paid active subscriptions'),

            Stat::make('MRR', '$' . number_format($mrr, 2))
                ->icon('heroicon-o-currency-dollar')
                ->color('success')
                ->description('Monthly Recurring Revenue'),

            Stat::make('Trialing', $trialingCount)
                ->icon('heroicon-o-clock')
                ->color('info')
                ->description('Users in trial period'),

            Stat::make('Past Due', $pastDueCount)
                ->icon('heroicon-o-exclamation-triangle')
                ->color($pastDueCount > 0 ? 'danger' : 'success')
                ->description('Payment failed — in grace period'),
        ];
    }

    private function countByStatus(array $statuses): int
    {
        if (!Schema::hasTable('subscriptions')) {
            return 0;
        }

        return DB::table('subscriptions')
            ->whereIn('status', $statuses)
            ->count();
    }

    private function calculateMrr(): float
    {
        if (!Schema::hasTable('subscriptions') || !Schema::hasTable('subscription_items') || !Schema::hasTable('plans')) {
            return 0.0;
        }

        // Sum monthly_price for active subscriptions, using the Plan's monthly_price
        // For yearly subscriptions, divide by 12 to get MRR equivalent
        return (float) DB::table('subscriptions')
            ->join('subscription_items', 'subscriptions.id', '=', 'subscription_items.subscription_id')
            ->join('plans', function ($join) {
                $join->on('plans.paddle_price_id_monthly', '=', 'subscription_items.price_id')
                     ->orOn('plans.paddle_price_id_yearly', '=', 'subscription_items.price_id');
            })
            ->whereIn('subscriptions.status', ['active', 'trialing'])
            ->selectRaw('SUM(CASE 
                WHEN subscription_items.price_id = plans.paddle_price_id_yearly THEN plans.annual_price / 12
                ELSE plans.monthly_price
            END) as mrr')
            ->value('mrr') ?? 0.0;
    }
}

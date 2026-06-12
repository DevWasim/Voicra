<?php

namespace App\Filament\Admin\Widgets;

use App\Services\Admin\AdminMetrics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RevenueOverviewWidget extends StatsOverviewWidget
{
    protected function getPollingInterval(): ?string
    {
        return null;
    }

    protected function getStats(): array
    {
        $mrr = app(AdminMetrics::class)->mrr();
        $newMrr = $this->sumSubscriptions('>=', now()->startOfMonth());
        $churnedMrr = $this->sumChurned();

        return [
            Stat::make('Total MRR', '$' . number_format($mrr, 2))->color('success'),
            Stat::make('New MRR This Month', '$' . number_format($newMrr, 2))->color('success'),
            Stat::make('Churned MRR This Month', '$' . number_format($churnedMrr, 2))->color('danger'),
            Stat::make('Net MRR Change', '$' . number_format($newMrr - $churnedMrr, 2))->color(($newMrr - $churnedMrr) >= 0 ? 'success' : 'danger'),
        ];
    }

    private function sumSubscriptions(string $operator, $date): float
    {
        if (! Schema::hasTable('subscriptions') || ! Schema::hasTable('subscription_items')) {
            return 0.0;
        }

        return (float) DB::table('subscriptions')
            ->join('subscription_items', 'subscriptions.id', '=', 'subscription_items.subscription_id')
            ->join('plans', function ($join) {
                $join->on('plans.paddle_price_id_monthly', '=', 'subscription_items.price_id')
                     ->orOn('plans.paddle_price_id_yearly', '=', 'subscription_items.price_id');
            })
            ->whereIn('subscriptions.status', ['active', 'trialing'])
            ->where('subscriptions.created_at', $operator, $date)
            ->selectRaw('SUM(CASE 
                WHEN subscription_items.price_id = plans.paddle_price_id_yearly THEN plans.annual_price / 12
                ELSE plans.monthly_price
            END) as mrr')
            ->value('mrr') ?? 0.0;
    }

    private function sumChurned(): float
    {
        if (! Schema::hasTable('subscriptions') || ! Schema::hasTable('subscription_items')) {
            return 0.0;
        }

        return (float) DB::table('subscriptions')
            ->join('subscription_items', 'subscriptions.id', '=', 'subscription_items.subscription_id')
            ->join('plans', function ($join) {
                $join->on('plans.paddle_price_id_monthly', '=', 'subscription_items.price_id')
                     ->orOn('plans.paddle_price_id_yearly', '=', 'subscription_items.price_id');
            })
            ->where('subscriptions.status', 'canceled')
            ->where('subscriptions.updated_at', '>=', now()->startOfMonth())
            ->selectRaw('SUM(CASE 
                WHEN subscription_items.price_id = plans.paddle_price_id_yearly THEN plans.annual_price / 12
                ELSE plans.monthly_price
            END) as mrr')
            ->value('mrr') ?? 0.0;
    }
}

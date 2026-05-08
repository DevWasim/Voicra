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
        if (! Schema::hasTable('subscriptions')) {
            return 0.0;
        }

        return (float) DB::table('subscriptions')->where('created_at', $operator, $date)->sum('amount');
    }

    private function sumChurned(): float
    {
        if (! Schema::hasTable('subscriptions')) {
            return 0.0;
        }

        return (float) DB::table('subscriptions')
            ->where('stripe_status', 'cancelled')
            ->where('updated_at', '>=', now()->startOfMonth())
            ->sum('amount');
    }
}

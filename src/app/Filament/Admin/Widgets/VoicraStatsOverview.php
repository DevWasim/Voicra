<?php

namespace App\Filament\Admin\Widgets;

use App\Services\Admin\AdminMetrics;
use App\Services\Admin\SettingStore;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VoicraStatsOverview extends StatsOverviewWidget
{
    protected function getPollingInterval(): ?string
    {
        return null;
    }

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $metrics = app(AdminMetrics::class);
        $budget = (float) app(SettingStore::class)->get('system', 'monthly_api_budget_usd', 1000);
        $apiCost = $metrics->apiCostForPeriod();
        $mrrChange = $metrics->monthOverMonthMrrPercent();
        $personaBreakdown = collect($metrics->personaRelationshipBreakdown())
            ->map(fn ($count, $relationship) => ucfirst((string) $relationship) . ': ' . $count)
            ->implode(' | ');

        return [
            Stat::make('Total Registered Users', number_format($metrics->userCount()))
                ->description($metrics->weekOverWeekUsersPercent() . '% week over week')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($metrics->sparkline('users'))
                ->color('primary'),
            Stat::make('Active Personas', number_format($metrics->activePersonaCount()))
                ->description($personaBreakdown ?: 'No relationship data yet')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),
            Stat::make('Monthly Recurring Revenue', '$' . number_format($metrics->mrr(), 2))
                ->description($mrrChange . '% month over month')
                ->descriptionIcon($mrrChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($mrrChange >= 0 ? 'success' : 'danger'),
            Stat::make('Total Conversations Today', number_format($metrics->conversationsToday()))
                ->description('Hourly activity')
                ->chart($metrics->hourlyConversationsToday())
                ->color('primary'),
            Stat::make('Voice Clones Pending', number_format($metrics->voiceClonesPending()))
                ->description($metrics->voiceClonesPending() > 10 ? 'Queue pressure high' : 'Queue stable')
                ->descriptionIcon($metrics->voiceClonesPending() > 10 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($metrics->voiceClonesPending() > 10 ? 'warning' : 'success'),
            Stat::make('Content Moderation Queue', number_format($metrics->moderationQueueCount()))
                ->description($metrics->moderationQueueCount() > 5 ? 'Needs attention' : 'Within response target')
                ->descriptionIcon('heroicon-m-shield-exclamation')
                ->color($metrics->moderationQueueCount() > 5 ? 'danger' : 'success'),
            Stat::make('API Cost This Month', '$' . number_format($apiCost, 2))
                ->description('Budget: $' . number_format($budget, 2))
                ->descriptionIcon('heroicon-m-calculator')
                ->color($apiCost > $budget ? 'danger' : ($apiCost > $budget * .8 ? 'warning' : 'success')),
            Stat::make('System Health', 'Live')
                ->description('App, Postgres, Redis, Horizon, Whisper')
                ->descriptionIcon('heroicon-m-heart')
                ->color('success'),
        ];
    }
}

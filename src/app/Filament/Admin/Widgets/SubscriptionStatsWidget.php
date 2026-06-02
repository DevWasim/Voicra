<?php

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SubscriptionStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $totalUsers = User::count() ?: 1; // Prevent division by zero
        $memoryUsers = User::where('plan', 'memory')->count();
        $voiceUsers = User::where('plan', 'voice')->count();
        $legacyUsers = User::where('plan', 'legacy')->count();
        
        $conversionRate = number_format((($voiceUsers + $legacyUsers) / $totalUsers) * 100, 2);

        return [
            Stat::make('Memory Plan Users', $memoryUsers)
                ->icon('heroicon-o-users')
                ->color('gray'),
            Stat::make('Voice Plan Users', $voiceUsers)
                ->icon('heroicon-o-sparkles')
                ->color('warning'),
            Stat::make('Legacy Plan Users', $legacyUsers)
                ->icon('heroicon-o-archive-box')
                ->color('primary'),
            Stat::make('Conversion Rate', "{$conversionRate}%")
                ->icon('heroicon-o-arrow-trending-up')
                ->color('success'),
        ];
    }
}

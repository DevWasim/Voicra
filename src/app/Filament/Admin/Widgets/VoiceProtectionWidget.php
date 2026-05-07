<?php

namespace App\Filament\Admin\Widgets;

use App\Models\ProtectedVoiceSample;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VoiceProtectionWidget extends StatsOverviewWidget
{
    protected function getPollingInterval(): ?string
    {
        return null;
    }

    protected function getStats(): array
    {
        $total = ProtectedVoiceSample::count();
        $active = ProtectedVoiceSample::where('is_active', true)->count();
        $verified = ProtectedVoiceSample::whereNotNull('verified_at')->count();
        $pending = ProtectedVoiceSample::whereNull('verified_at')
            ->whereNotNull('voice_embedding')
            ->count();

        return [
            Stat::make('Protected Voices', number_format($active))
                ->description($total . ' total samples')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('success'),
            Stat::make('Verified', number_format($verified))
                ->description('Identity confirmed')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),
            Stat::make('Pending Review', number_format($pending))
                ->description('Awaiting verification')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pending > 0 ? 'warning' : 'success'),
        ];
    }
}
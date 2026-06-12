<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\CountryCoverageWidget;
use App\Filament\Admin\Widgets\ModerationAnalyticsWidget;
use App\Filament\Admin\Widgets\PaddleBillingHealthWidget;
use App\Filament\Admin\Widgets\SystemHealthWidget;
use App\Filament\Admin\Widgets\VoicraStatsOverview;
use App\Filament\Admin\Widgets\VoiceProtectionWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 0;

    public function getWidgets(): array
    {
        return [
            VoicraStatsOverview::class,
            VoiceProtectionWidget::class,
            PaddleBillingHealthWidget::class,
            ModerationAnalyticsWidget::class,
            SystemHealthWidget::class,
            CountryCoverageWidget::class,
        ];
    }
}

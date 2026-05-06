<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\SystemHealthWidget;
use App\Filament\Admin\Widgets\VoicraStatsOverview;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = 0;

    public function getWidgets(): array
    {
        return [
            VoicraStatsOverview::class,
            SystemHealthWidget::class,
        ];
    }
}

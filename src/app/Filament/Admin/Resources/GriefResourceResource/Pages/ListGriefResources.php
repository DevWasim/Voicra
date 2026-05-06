<?php

namespace App\Filament\Admin\Resources\GriefResourceResource\Pages;

use App\Filament\Admin\Resources\GriefResourceResource;
use App\Filament\Admin\Widgets\CountryCoverageWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGriefResources extends ListRecords
{
    protected static string $resource = GriefResourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CountryCoverageWidget::class,
        ];
    }
}

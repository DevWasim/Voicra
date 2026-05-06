<?php

namespace App\Filament\Admin\Resources\ProtectedVoiceSampleResource\Pages;

use App\Filament\Admin\Resources\ProtectedVoiceSampleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProtectedVoiceSamples extends ListRecords
{
    protected static string $resource = ProtectedVoiceSampleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Add Protected Voice')
                ->icon('heroicon-o-plus'),
        ];
    }
}
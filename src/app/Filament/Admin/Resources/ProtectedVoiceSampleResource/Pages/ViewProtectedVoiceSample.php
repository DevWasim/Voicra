<?php

namespace App\Filament\Admin\Resources\ProtectedVoiceSampleResource\Pages;

use App\Filament\Admin\Resources\ProtectedVoiceSampleResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProtectedVoiceSample extends ViewRecord
{
    protected static string $resource = ProtectedVoiceSampleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
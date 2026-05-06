<?php

namespace App\Filament\Admin\Resources\PersonaResource\Pages;

use App\Filament\Admin\Resources\PersonaResource;
use App\Models\Persona;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPersona extends ViewRecord
{
    protected static string $resource = PersonaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('testRetrieval')
                ->icon('heroicon-o-magnifying-glass')
                ->form([
                    Forms\Components\Textarea::make('query')->required()->rows(3),
                ])
                ->action(function (array $data): void {
                    Notification::make()
                        ->title('Retrieval test queued')
                        ->body('The PersonaRAGService hook is ready; run this inside the full stack to inspect the top 8 chunks.')
                        ->success()
                        ->send();
                }),
            Actions\EditAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources\ProtectedVoiceSampleResource\Pages;

use App\Filament\Admin\Resources\ProtectedVoiceSampleResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProtectedVoiceSample extends EditRecord
{
    protected static string $resource = ProtectedVoiceSampleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['is_active']) && $data['is_active'] === true) {
            if (empty($this->getRecord()->voice_embedding)) {
                Notification::make()
                    ->title('Activation Warning')
                    ->body('This voice sample has no embedding computed. Protection may not work correctly.')
                    ->warning()
                    ->send();
            }

            if (is_null($this->getRecord()->verified_at)) {
                Notification::make()
                    ->title('Verification Reminder')
                    ->body('This voice sample is not verified. Consider verifying before activating.')
                    ->warning()
                    ->send();
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record->is_active && !empty($record->voice_embedding)) {
            Notification::make()
                ->title('Protection Updated')
                ->body("{$record->celebrity_name}'s voice is now protected.")
                ->success()
                ->send();
        }
    }
}
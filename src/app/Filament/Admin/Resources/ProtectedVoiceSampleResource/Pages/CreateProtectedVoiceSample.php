<?php

namespace App\Filament\Admin\Resources\ProtectedVoiceSampleResource\Pages;

use App\Filament\Admin\Resources\ProtectedVoiceSampleResource;
use App\Models\ProtectedVoiceSample;
use App\Services\CelebrityVoiceProtectionService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateProtectedVoiceSample extends CreateRecord
{
    protected static string $resource = ProtectedVoiceSampleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (!empty($data['audio_file'])) {
            $file = $data['audio_file'];
            $filename = $file->getClientOriginalName();
            $path = 'protected-voice-samples/' . date('Y/m') . '/' . uniqid() . '_' . $filename;

            Storage::disk('s3')->put($path, file_get_contents($file));

            $data['storage_path'] = $path;
            unset($data['audio_file']);
        }

        $data['uploaded_by'] = auth('admin')->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        $service = app(CelebrityVoiceProtectionService::class);

        if ($service->computeAndStoreEmbedding($record)) {
            Notification::make()
                ->title('Voice Sample Uploaded')
                ->body("{$record->celebrity_name}'s voice sample uploaded and embedding computed. Please verify to activate protection.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Voice Sample Uploaded')
                ->body("{$record->celebrity_name}'s voice sample uploaded. Please compute embedding manually.")
                ->warning()
                ->send();
        }
    }
}
<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ProtectedVoiceSampleResource\Pages;
use App\Models\ProtectedVoiceSample;
use App\Services\CelebrityVoiceProtectionService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class ProtectedVoiceSampleResource extends Resource
{
    protected static ?string $model = ProtectedVoiceSample::class;

    protected static ?string $navigationGroup = 'Security';

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'celebrity_name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Celebrity Information')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('celebrity_name')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Full name of the protected celebrity/public figure'),
                        Forms\Components\Select::make('category')
                            ->options(ProtectedVoiceSample::CATEGORIES)
                            ->required()
                            ->helperText('Category of the public figure'),
                    ]),
                Forms\Components\Section::make('Voice Sample')
                    ->schema([
                        Forms\Components\FileUpload::make('audio_file')
                            ->label('Upload Voice Sample')
                            ->acceptedFileTypes(['audio/*'])
                            ->maxSize(50 * 1024)
                            ->helperText('Max 50MB. Supported: mp3, wav, m4a, ogg')
                            ->directory('protected-voice-samples')
                            ->storeFile(false)
                            ->hidden(fn (string $operation): bool => $operation === 'edit'),
                        Forms\Components\TextInput::make('storage_path')
                            ->label('Storage Path')
                            ->visible(fn (string $operation): bool => $operation === 'edit')
                            ->disabled(),
                        Forms\Components\TextInput::make('audio_hash')
                            ->label('Audio Hash (SHA-256)')
                            ->visible(fn (string $operation): bool => $operation === 'edit')
                            ->disabled()
                            ->copyable(),
                    ]),
                Forms\Components\Section::make('Detection Settings')
                    ->columns(2)
                    ->visible(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        Forms\Components\TextInput::make('similarity_threshold')
                            ->numeric()
                            ->minValue(0.5)
                            ->maxValue(1.0)
                            ->step(0.01)
                            ->default(0.85)
                            ->helperText('Similarity threshold (0.5-1.0). Higher = stricter protection'),
                        Forms\Components\TextInput::make('source')
                            ->maxLength(255)
                            ->helperText('Source of the sample (e.g., dataset name, manual upload)'),
                    ]),
                Forms\Components\Section::make('Status')
                    ->visible(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('Enable protection for this voice sample'),
                        Forms\Components\DateTimePicker::make('verified_at')
                            ->label('Verified At')
                            ->helperText('Timestamp when sample was verified by admin'),
                    ]),
                Forms\Components\Textarea::make('notes')
                    ->maxLength(1000)
                    ->columnSpanFull()
                    ->helperText('Optional notes about this protected voice sample'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['uploadedBy']))
            ->columns([
                Tables\Columns\TextColumn::make('celebrity_name')
                    ->searchable()
                    ->sortable()
                    ->weight(fn (ProtectedVoiceSample $record) => $record->is_active ? 'bold' : 'normal'),
                Tables\Columns\BadgeColumn::make('category')
                    ->colors([
                        'danger' => ProtectedVoiceSample::CATEGORY_POLITICIAN,
                        'warning' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
                        'info' => ProtectedVoiceSample::CATEGORY_MUSICIAN,
                        'primary' => [
                            ProtectedVoiceSample::CATEGORY_ACTOR,
                            ProtectedVoiceSample::CATEGORY_INFLUENCER,
                        ],
                        'gray' => [
                            ProtectedVoiceSample::CATEGORY_PUBLIC_FIGURE,
                            ProtectedVoiceSample::CATEGORY_OTHER,
                        ],
                    ]),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active')
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),
                Tables\Columns\IconColumn::make('verified_at')
                    ->boolean()
                    ->label('Verified')
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-question-mark-circle'),
                Tables\Columns\TextColumn::make('similarity_threshold')
                    ->numeric(2)
                    ->suffix('%')
                    ->label('Threshold'),
                Tables\Columns\TextColumn::make('audio_hash')
                    ->label('Hash')
                    ->limit(16)
                    ->copyable(),
                Tables\Columns\TextColumn::make('source')
                    ->limit(30)
                    ->placeholder('Manual'),
                Tables\Columns\TextColumn::make('uploadedBy.name')
                    ->label('Uploaded by')
                    ->placeholder('System'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options(ProtectedVoiceSample::CATEGORIES),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active status'),
                Tables\Filters\TernaryFilter::make('verified_at')
                    ->label('Verified status')
                    ->placeholder('All')
                    ->trueLabel('Verified only')
                    ->falseLabel('Unverified only'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('play')
                    ->label('Play')
                    ->icon('heroicon-o-play-circle')
                    ->action(function (ProtectedVoiceSample $record) {
                        if ($record->storage_path && Storage::disk('s3')->exists($record->storage_path)) {
                            $url = Storage::disk('s3')->url($record->storage_path);
                            Notification::make()
                                ->title('Audio Playback')
                                ->body("Audio URL: {$url}")
                                ->success()
                                ->send();
                        }
                    })
                    ->visible(fn (ProtectedVoiceSample $record) => !empty($record->storage_path)),
                Tables\Actions\Action::make('compute_embedding')
                    ->label('Compute Embedding')
                    ->icon('heroicon-o-cpu-chip')
                    ->requiresConfirmation()
                    ->action(function (ProtectedVoiceSample $record) {
                        $service = app(CelebrityVoiceProtectionService::class);
                        $success = $service->computeAndStoreEmbedding($record);

                        Notification::make()
                            ->title($success ? 'Embedding Computed' : 'Embedding Failed')
                            ->body($success
                                ? 'Voice embedding has been computed and stored successfully.'
                                : 'Failed to compute embedding. Please check the audio file.')
                            ->theme($success ? 'success' : 'danger')
                            ->send();
                    })
                    ->visible(fn (ProtectedVoiceSample $record) =>
                        !empty($record->storage_path) && empty($record->voice_embedding)),
                Tables\Actions\Action::make('verify')
                    ->label('Verify')
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->action(function (ProtectedVoiceSample $record) {
                        $record->verify();

                        Notification::make()
                            ->title('Sample Verified')
                            ->body("{$record->celebrity_name}'s voice sample has been verified.")
                            ->success()
                            ->send();
                    })
                    ->visible(fn (ProtectedVoiceSample $record) => is_null($record->verified_at)),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->visible(fn () => auth('admin')->user()?->hasRole('Super Admin')),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activate Selected')
                        ->icon('heroicon-o-check-circle')
                        ->action(function ($records) {
                            $records->each->activate();
                            Notification::make()
                                ->title('Samples Activated')
                                ->body(count($records) . ' voice samples have been activated.')
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Deactivate Selected')
                        ->icon('heroicon-o-x-circle')
                        ->action(function ($records) {
                            $records->each->deactivate();
                            Notification::make()
                                ->title('Samples Deactivated')
                                ->body(count($records) . ' voice samples have been deactivated.')
                                ->warning()
                                ->send();
                        }),
                    Tables\Actions\BulkAction::make('compute_embeddings')
                        ->label('Compute Embeddings')
                        ->icon('heroicon-o-cpu-chip')
                        ->action(function ($records) {
                            $service = app(CelebrityVoiceProtectionService::class);
                            $successCount = 0;

                            foreach ($records as $record) {
                                if ($service->computeAndStoreEmbedding($record)) {
                                    $successCount++;
                                }
                            }

                            Notification::make()
                                ->title('Embedding Computation')
                                ->body("Computed embeddings for {$successCount} of " . count($records) . " samples.")
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->headerActions([
                Action::make('stats')
                    ->label('Protection Stats')
                    ->icon('heroicon-o-chart-bar')
                    ->modalContent(fn () => view('filament.admin.components.protection-stats', [
                        'stats' => app(CelebrityVoiceProtectionService::class)->getProtectionStats(),
                    ])),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Celebrity Information')
                    ->columns(2)
                    ->schema([
                        Infolists\Components\TextEntry::make('celebrity_name'),
                        Infolists\Components\TextEntry::make('category')->badge(),
                    ]),
                Infolists\Components\Section::make('Voice Sample')
                    ->schema([
                        Infolists\Components\TextEntry::make('storage_path'),
                        Infolists\Components\TextEntry::make('audio_hash')->copyable(),
                        Infolists\Components\TextEntry::make('voice_embedding')
                            ->label('Embedding')
                            ->state(function (ProtectedVoiceSample $record) {
                                $emb = $record->voice_embedding;
                                return $emb ? count($emb) . ' dimensions' : 'Not computed';
                            }),
                    ]),
                Infolists\Components\Section::make('Detection Settings')
                    ->columns(2)
                    ->schema([
                        Infolists\Components\TextEntry::make('similarity_threshold')
                            ->numeric(2)
                            ->suffix('%'),
                        Infolists\Components\TextEntry::make('source'),
                    ]),
                Infolists\Components\Section::make('Status')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\IconEntry::make('is_active')
                            ->boolean()
                            ->label('Active'),
                        Infolists\Components\IconEntry::make('verified_at')
                            ->boolean()
                            ->label('Verified'),
                        Infolists\Components\TextEntry::make('uploadedBy.name')
                            ->label('Uploaded By'),
                    ]),
                Infolists\Components\Section::make('Notes')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes'),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProtectedVoiceSamples::route('/'),
            'create' => Pages\CreateProtectedVoiceSample::route('/create'),
            'view' => Pages\ViewProtectedVoiceSample::route('/{record}'),
            'edit' => Pages\EditProtectedVoiceSample::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ProtectedVoiceSample::where('is_active', true)->count();
        return $count > 0 ? (string) $count : null;
    }
}
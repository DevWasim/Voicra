<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PersonaResource\Pages;
use App\Models\Persona;
use App\Services\PersonaRAGService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class PersonaResource extends Resource
{
    protected static ?string $model = Persona::class;

    protected static ?string $navigationGroup = 'People';

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?int $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Persona')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->required(),
                    Forms\Components\Select::make('relationship')
                        ->options([
                            'child' => 'Child',
                            'parent' => 'Parent',
                            'sibling' => 'Sibling',
                            'spouse' => 'Spouse',
                            'grandparent' => 'Grandparent',
                            'friend' => 'Friend',
                        ])
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->options(['active' => 'Active', 'ready' => 'Ready', 'suspended' => 'Suspended', 'processing' => 'Processing', 'failed' => 'Failed', 'draft' => 'Draft'])
                        ->required(),
                    Forms\Components\Select::make('voice_clone_status')
                        ->options(['pending' => 'Pending', 'cloned' => 'Cloned', 'failed' => 'Failed', 'transcribing' => 'Transcribing'])
                        ->required(),
                    Forms\Components\TextInput::make('eleven_voice_id')->maxLength(255),
                    Forms\Components\Textarea::make('personality_summary')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user'])->withCount(['memoryChunks', 'audioSamples']))
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('Persona ID')->copyable()->limit(8),
                Tables\Columns\ImageColumn::make('profile_photo_path')->label('Photo')->circular(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('relationship')->badge(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created by')
                    ->description(fn (Persona $record) => $record->user?->email)
                    ->url(fn (Persona $record) => $record->user ? UserResource::getUrl('view', ['record' => $record->user]) : null),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'active', 'ready' => 'success',
                        'suspended', 'failed' => 'danger',
                        'processing' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('voice_clone_status')->badge(),
                Tables\Columns\TextColumn::make('memory_chunks_count')->label('Chunks')->sortable(),
                Tables\Columns\TextColumn::make('audio_samples_count')->label('Audio')->sortable(),
                Tables\Columns\TextColumn::make('confidence_score_average')->numeric(2)->sortable(),
                Tables\Columns\TextColumn::make('eleven_voice_id')->limit(16)->copyable(),
                Tables\Columns\TextColumn::make('storage_bytes')->label('Storage')->formatStateUsing(fn ($state) => number_format(((int) $state) / 1048576, 2) . ' MB'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('last_conversation_at')->since()->placeholder('Never'),
            ])
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Active', 'ready' => 'Ready', 'suspended' => 'Suspended', 'processing' => 'Processing', 'failed' => 'Failed', 'draft' => 'Draft']),
                SelectFilter::make('relationship')->options(['child' => 'Child', 'parent' => 'Parent', 'sibling' => 'Sibling', 'spouse' => 'Spouse', 'grandparent' => 'Grandparent', 'friend' => 'Friend']),
                SelectFilter::make('voice_clone_status')->options(['pending' => 'Pending', 'cloned' => 'Cloned', 'failed' => 'Failed', 'transcribing' => 'Transcribing']),
                Filter::make('created_between')
                    ->form([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))),
                Filter::make('confidence_range')
                    ->form([
                        Forms\Components\TextInput::make('min')->numeric()->minValue(0)->maxValue(1),
                        Forms\Components\TextInput::make('max')->numeric()->minValue(0)->maxValue(1),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['min'] ?? null, fn (Builder $query, $min) => $query->where('confidence_score_average', '>=', $min))
                        ->when($data['max'] ?? null, fn (Builder $query, $max) => $query->where('confidence_score_average', '<=', $max))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('suspend')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (Persona $record) => $record->update(['status' => 'suspended']))
                    ->visible(fn () => auth('admin')->user()?->can('personas.suspend')),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->visible(fn () => auth('admin')->user()?->hasRole('Super Admin')),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Tabs::make('Persona Detail')
                ->tabs([
                    Infolists\Components\Tabs\Tab::make('Overview')
                        ->schema([
                            Infolists\Components\TextEntry::make('name'),
                            Infolists\Components\TextEntry::make('relationship')->badge(),
                            Infolists\Components\TextEntry::make('status')->badge(),
                            Infolists\Components\TextEntry::make('voice_clone_status')->badge(),
                            Infolists\Components\TextEntry::make('eleven_voice_id')->copyable(),
                            Infolists\Components\TextEntry::make('confidence_health')
                                ->label('Confidence health')
                                ->state(fn (Persona $record) => static::confidenceLabel($record))
                                ->badge()
                                ->color(fn (Persona $record) => static::confidenceColor($record)),
                            Infolists\Components\TextEntry::make('confidence_recommendation')
                                ->label('Recommendation')
                                ->state(fn (Persona $record) => ($record->confidence_score_average ?? 0) >= .55 ? 'Voice and memory data is strong' : 'Consider asking the user to upload more audio or chat data')
                                ->columnSpanFull(),
                        ])->columns(3),
                    Infolists\Components\Tabs\Tab::make('Audio Samples')
                        ->schema([
                            Infolists\Components\RepeatableEntry::make('audioSamples')
                                ->schema([
                                    Infolists\Components\TextEntry::make('original_filename')->label('Filename'),
                                    Infolists\Components\TextEntry::make('duration_seconds')->suffix(' sec'),
                                    Infolists\Components\TextEntry::make('format'),
                                    Infolists\Components\TextEntry::make('file_size_bytes')->formatStateUsing(fn ($state) => number_format(((int) $state) / 1048576, 2) . ' MB'),
                                    Infolists\Components\TextEntry::make('whisper_confidence')->numeric(2),
                                    Infolists\Components\TextEntry::make('quality_score')->badge(),
                                    Infolists\Components\TextEntry::make('status')->badge(),
                                ])->columns(4),
                        ]),
                    Infolists\Components\Tabs\Tab::make('Memory Chunks')
                        ->schema([
                            Infolists\Components\RepeatableEntry::make('memoryChunks')
                                ->schema([
                                    Infolists\Components\TextEntry::make('id')->label('Chunk')->copyable()->limit(8),
                                    Infolists\Components\TextEntry::make('source_type')->badge(),
                                    Infolists\Components\TextEntry::make('raw_text')->limit(120)->columnSpanFull(),
                                    Infolists\Components\TextEntry::make('token_count'),
                                ])->columns(3),
                        ]),
                    Infolists\Components\Tabs\Tab::make('Consent')
                        ->schema([
                            Infolists\Components\IconEntry::make('consent_verified')->boolean(),
                            Infolists\Components\TextEntry::make('consent_verified_at')->dateTime(),
                            Infolists\Components\TextEntry::make('consentVerification.ip_address')->label('IP'),
                            Infolists\Components\TextEntry::make('consentVerification.user_agent')->columnSpanFull(),
                            Infolists\Components\TextEntry::make('consentVerification.consent_document_version_hash')->copyable()->columnSpanFull(),
                        ])->columns(2),
                    Infolists\Components\Tabs\Tab::make('Activity')
                        ->schema([
                            Infolists\Components\TextEntry::make('activity_hint')
                                ->state('Use Compliance > Audit Log to inspect immutable activity entries for this persona.')
                                ->columnSpanFull(),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function confidenceLabel(Persona $persona): string
    {
        $score = $persona->confidence_score_average ?? 0;

        return match (true) {
            $score > .75 => 'Excellent',
            $score >= .55 => 'Good',
            default => 'Low',
        };
    }

    public static function confidenceColor(Persona $persona): string
    {
        $score = $persona->confidence_score_average ?? 0;

        return match (true) {
            $score > .75 => 'success',
            $score >= .55 => 'warning',
            default => 'danger',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPersonas::route('/'),
            'view' => Pages\ViewPersona::route('/{record}'),
            'edit' => Pages\EditPersona::route('/{record}/edit'),
        ];
    }
}

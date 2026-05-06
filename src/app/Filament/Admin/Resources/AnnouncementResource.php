<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AnnouncementResource\Pages;
use App\Jobs\BroadcastAnnouncementJob;
use App\Models\Announcement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $navigationGroup = 'Content';

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 95;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Announcement')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')->required()->maxLength(255),
                    Forms\Components\Select::make('target_audience')
                        ->options([
                            'all' => 'All Users',
                            'free' => 'Free Plan Only',
                            'paid' => 'Remembrance and Eternal',
                            'specific' => 'Specific User IDs',
                        ])
                        ->required()
                        ->default('all'),
                    Forms\Components\TagsInput::make('target_user_ids'),
                    Forms\Components\DateTimePicker::make('scheduled_for'),
                    Forms\Components\RichEditor::make('body')->required()->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('target_audience')->badge(),
                Tables\Columns\TextColumn::make('scheduled_for')->dateTime()->placeholder('Immediate'),
                Tables\Columns\TextColumn::make('sent_at')->dateTime()->placeholder('Not sent'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('send')
                    ->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()
                    ->action(function (Announcement $record): void {
                        BroadcastAnnouncementJob::dispatch($record);
                        Notification::make()->title('Announcement dispatch queued')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}

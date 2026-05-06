<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\GriefResourceResource\Pages;
use App\Filament\Admin\Widgets\CountryCoverageWidget;
use App\Models\GriefResource;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GriefResourceResource extends Resource
{
    protected static ?string $model = GriefResource::class;

    protected static ?string $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Grief Resources';

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?int $navigationSort = 90;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Resource')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')->required()->maxLength(255),
                    Forms\Components\TextInput::make('organization_name')->required()->maxLength(255),
                    Forms\Components\TagsInput::make('countries')->placeholder('US')->helperText('ISO country codes.'),
                    Forms\Components\TagsInput::make('languages')->placeholder('en'),
                    Forms\Components\Select::make('resource_type')
                        ->options([
                            'hotline' => 'Hotline',
                            'chat_support' => 'Chat Support',
                            'online_community' => 'Online Community',
                            'counseling' => 'Counseling',
                            'articles' => 'Articles',
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('url_or_phone')->required()->maxLength(255),
                    Forms\Components\Toggle::make('is_active')->default(true),
                    Forms\Components\TextInput::make('display_order')->numeric()->default(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('display_order')
            ->reorderable('display_order')
            ->columns([
                Tables\Columns\TextColumn::make('display_order')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('title')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('organization_name')->searchable(),
                Tables\Columns\TextColumn::make('resource_type')->badge(),
                Tables\Columns\TextColumn::make('countries')->badge()->separator(','),
                Tables\Columns\TextColumn::make('languages')->badge()->separator(','),
                Tables\Columns\TextColumn::make('url_or_phone')->copyable()->limit(35),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('bulkImportCsv')
                    ->label('Bulk Import CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        Forms\Components\FileUpload::make('csv')->acceptedFileTypes(['text/csv', 'text/plain'])->disk('local')->directory('imports'),
                    ])
                    ->action(fn () => null),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGriefResources::route('/'),
            'create' => Pages\CreateGriefResource::route('/create'),
            'edit' => Pages\EditGriefResource::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PlanResource\Pages;
use App\Models\Plan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Illuminate\Support\Str;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'System';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (string $operation, $state, Forms\Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true),
                    TextInput::make('tagline')->columnSpanFull(),
                    TextInput::make('monthly_price')
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    TextInput::make('annual_price')
                        ->numeric()
                        ->prefix('$'),
                    TextInput::make('payment_link_monthly')
                        ->url(),
                    TextInput::make('payment_link_annual')
                        ->url(),
                    TextInput::make('cta_label')
                        ->required()
                        ->default('Get started'),
                    TextInput::make('cta_sublabel'),
                    TextInput::make('badge_text'),
                    TextInput::make('sort_order')
                        ->numeric()
                        ->default(0),
                    Toggle::make('is_featured')
                        ->default(false),
                    Toggle::make('is_active')
                        ->default(true),
                    Textarea::make('testimonial_text')
                        ->columnSpanFull(),
                    TextInput::make('testimonial_avatar')
                        ->columnSpanFull(),
                ]),
                Repeater::make('features')
                    ->relationship()
                    ->schema([
                        TextInput::make('label')->required(),
                        Select::make('feature_key')
                            ->options([
                                'max_personas' => 'Max Personas',
                                'max_conversations_per_month' => 'Max Conversations per Month',
                                'voice_enabled' => 'Voice Enabled',
                                'max_storage_mb' => 'Max Storage (MB)',
                                'family_sharing_limit' => 'Family Sharing Limit',
                                'hd_voice_enabled' => 'HD Voice Enabled',
                                'offline_export_enabled' => 'Offline Export Enabled',
                            ])
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => [$search => $search])
                            ->getOptionLabelUsing(fn ($value): ?string => $value),
                        TextInput::make('feature_value')
                            ->helperText('A number like "1", "10", "unlimited", or boolean "true"/"false"'),
                        Toggle::make('is_highlighted')
                            ->default(false),
                        TextInput::make('highlight_note'),
                        Toggle::make('is_active')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(2)
                    ->orderColumn('sort_order')
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                    ->columnSpanFull()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('monthly_price')
                    ->money('usd')
                    ->sortable(),
                Tables\Columns\TextColumn::make('annual_price')
                    ->money('usd')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_featured')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('features_count')
                    ->counts('features'),
                Tables\Columns\TextColumn::make('sort_order')
                    ->numeric()
                    ->sortable(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalDescription('Are you sure you want to delete this plan? This will remove the plan and all its features permanently and will affect any users currently on this plan.'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'edit' => Pages\EditPlan::route('/{record}/edit'),
        ];
    }
}

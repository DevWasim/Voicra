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
use Filament\Forms\Components\Section;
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
                Section::make('Plan Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, Forms\Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Textarea::make('tagline')
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->columnSpanFull()
                            ->helperText('Shown on the public pricing page'),
                    ]),

                Section::make('Pricing')
                    ->columns(2)
                    ->schema([
                        TextInput::make('monthly_price')
                            ->numeric()
                            ->prefix('$')
                            ->required(),
                        TextInput::make('annual_price')
                            ->numeric()
                            ->prefix('$'),
                    ]),

                Section::make('Paddle Billing')
                    ->description('Paddle Price IDs from your Paddle dashboard. These are the ONLY place price IDs should be stored.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('paddle_price_id_monthly')
                            ->label('Monthly Price ID')
                            ->placeholder('pri_01h...')
                            ->helperText('Paddle Price ID for monthly billing'),
                        TextInput::make('paddle_price_id_yearly')
                            ->label('Yearly Price ID')
                            ->placeholder('pri_01h...')
                            ->helperText('Paddle Price ID for yearly billing'),
                        TextInput::make('trial_days')
                            ->numeric()
                            ->default(0)
                            ->helperText('Number of trial days for this plan (0 = no trial)'),
                    ]),

                Section::make('Feature Limits')
                    ->description('Set to empty/null for unlimited')
                    ->columns(2)
                    ->schema([
                        TextInput::make('max_personas')
                            ->numeric()
                            ->nullable()
                            ->helperText('Max memorial personas. Empty = unlimited.'),
                        TextInput::make('max_voice_minutes')
                            ->numeric()
                            ->nullable()
                            ->helperText('Max voice minutes per month. Empty = unlimited.'),
                    ]),

                Section::make('Display Settings')
                    ->columns(2)
                    ->schema([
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
                            ->default(true)
                            ->helperText('Inactive plans are hidden from the pricing page'),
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
                                'max_audio_samples' => 'Max Audio Samples',
                                'voice_enabled' => 'Voice Enabled',
                                'voice_cloning_enabled' => 'Voice Cloning Enabled',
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
                Tables\Columns\TextColumn::make('slug')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('monthly_price')
                    ->money('usd')
                    ->sortable(),
                Tables\Columns\TextColumn::make('annual_price')
                    ->money('usd')
                    ->sortable(),
                Tables\Columns\TextColumn::make('paddle_price_id_monthly')
                    ->label('Paddle Monthly')
                    ->limit(20)
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('paddle_price_id_yearly')
                    ->label('Paddle Yearly')
                    ->limit(20)
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('max_personas')
                    ->label('Personas')
                    ->default('∞'),
                Tables\Columns\TextColumn::make('trial_days')
                    ->label('Trial')
                    ->suffix(' days'),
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
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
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

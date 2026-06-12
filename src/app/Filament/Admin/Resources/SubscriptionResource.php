<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SubscriptionResource\Pages;
use App\Models\Subscription;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static ?string $navigationGroup = 'Revenue';

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?int $navigationSort = 40;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Subscription Override')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('type')->maxLength(255),
                    Forms\Components\Select::make('status')
                        ->options([
                            'active' => 'Active',
                            'past_due' => 'Past Due',
                            'canceled' => 'Canceled',
                            'trialing' => 'Trialing',
                            'paused' => 'Paused',
                        ])
                        ->required(),
                    Forms\Components\DateTimePicker::make('trial_ends_at'),
                    Forms\Components\DateTimePicker::make('ends_at'),
                    Forms\Components\DateTimePicker::make('paused_at'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('billable'))
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Plan Type')
                    ->sortable(),
                Tables\Columns\TextColumn::make('billable.name')
                    ->label('User')
                    ->description(fn (Subscription $record) => $record->billable?->email)
                    ->url(fn (Subscription $record) => $record->billable ? UserResource::getUrl('view', ['record' => $record->billable]) : null),
                Tables\Columns\TextColumn::make('paddle_id')
                    ->label('Paddle ID')
                    ->copyable()
                    ->limit(18),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => str($state ?? 'active')->replace('_', ' ')->title())
                    ->color(fn (?string $state) => match ($state) {
                        'active', 'trialing' => 'success',
                        'past_due' => 'warning',
                        'canceled' => 'danger',
                        'paused' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('price_id')
                    ->label('Price ID')
                    ->copyable()
                    ->limit(20)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('trial_ends_at')
                    ->label('Trial Ends')
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Ends At')
                    ->date(),
                Tables\Columns\TextColumn::make('paused_at')
                    ->label('Paused')
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'active' => 'Active',
                    'past_due' => 'Past Due',
                    'canceled' => 'Canceled',
                    'trialing' => 'Trialing',
                    'paused' => 'Paused',
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->visible(fn () => auth('admin')->user()?->can('subscriptions.override')),
                Tables\Actions\Action::make('cancelAtPeriodEnd')
                    ->label('Cancel Subscription')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (Subscription $record) => $record->update(['status' => 'canceled', 'ends_at' => now()]))
                    ->visible(fn () => auth('admin')->user()?->can('subscriptions.override')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptions::route('/'),
            'view' => Pages\ViewSubscription::route('/{record}'),
            'edit' => Pages\EditSubscription::route('/{record}/edit'),
        ];
    }
}

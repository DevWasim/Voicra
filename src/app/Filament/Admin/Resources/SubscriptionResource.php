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
                    Forms\Components\TextInput::make('plan_name')->maxLength(255),
                    Forms\Components\Select::make('stripe_status')
                        ->options([
                            'active' => 'Active',
                            'past_due' => 'Past Due',
                            'cancelled' => 'Cancelled',
                            'trialing' => 'Trialing',
                            'paused' => 'Paused',
                        ])
                        ->required(),
                    Forms\Components\DateTimePicker::make('current_period_start'),
                    Forms\Components\DateTimePicker::make('current_period_end'),
                    Forms\Components\TextInput::make('amount')->numeric()->prefix('$'),
                    Forms\Components\TextInput::make('currency')->maxLength(3),
                    Forms\Components\Toggle::make('auto_renew'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user', 'plan'))
            ->columns([
                Tables\Columns\TextColumn::make('plan_name')->label('Plan')->default(fn (Subscription $record) => $record->plan?->display_name)->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (Subscription $record) => $record->user?->email)
                    ->url(fn (Subscription $record) => $record->user ? UserResource::getUrl('view', ['record' => $record->user]) : null),
                Tables\Columns\TextColumn::make('stripe_id')->label('Stripe subscription')->copyable()->limit(18),
                Tables\Columns\TextColumn::make('stripe_status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => str($state ?? 'active')->replace('_', ' ')->title())
                    ->color(fn (?string $state) => match ($state) {
                        'active', 'trialing' => 'success',
                        'past_due' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('current_period_start')->date(),
                Tables\Columns\TextColumn::make('current_period_end')->date(),
                Tables\Columns\TextColumn::make('amount')->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('currency')->formatStateUsing(fn (?string $state) => strtoupper($state ?? 'USD')),
                Tables\Columns\IconColumn::make('auto_renew')->boolean(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('stripe_status')->options([
                    'active' => 'Active',
                    'past_due' => 'Past Due',
                    'cancelled' => 'Cancelled',
                    'trialing' => 'Trialing',
                    'paused' => 'Paused',
                ]),
                SelectFilter::make('plan_id')->relationship('plan', 'display_name')->label('Plan'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->visible(fn () => auth('admin')->user()?->can('subscriptions.override')),
                Tables\Actions\Action::make('cancelAtPeriodEnd')
                    ->label('Cancel Subscription')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (Subscription $record) => $record->update(['auto_renew' => false, 'ends_at' => $record->current_period_end]))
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

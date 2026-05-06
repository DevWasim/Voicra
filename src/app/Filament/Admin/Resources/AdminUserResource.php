<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AdminUserResource\Pages;
use App\Models\AdminUser;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class AdminUserResource extends Resource
{
    protected static ?string $model = AdminUser::class;

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Admin Users';

    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?int $navigationSort = 110;

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->hasRole('Super Admin') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Admin')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->email()->required()->maxLength(255),
                    Forms\Components\Select::make('role')
                        ->options(fn () => Role::query()->where('guard_name', 'admin')->pluck('name', 'name')->all())
                        ->required(),
                    Forms\Components\Toggle::make('is_active')->default(true),
                    Forms\Components\Placeholder::make('two_factor_status')
                        ->content(fn (?AdminUser $record) => $record?->has2faConfirmed() ? 'Confirmed' : 'Not configured'),
                    Forms\Components\Placeholder::make('last_login_at')
                        ->content(fn (?AdminUser $record) => optional($record?->last_login_at)->toDayDateTimeString() ?: 'Never'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('role')->badge(),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
                Tables\Columns\IconColumn::make('two_factor_confirmed_at')->label('2FA')->boolean(fn ($state) => filled($state)),
                Tables\Columns\TextColumn::make('last_login_at')->dateTime()->placeholder('Never'),
                Tables\Columns\TextColumn::make('last_login_ip')->copyable()->placeholder('Unknown'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('reset2fa')
                    ->label('Reset 2FA')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(fn (AdminUser $record) => $record->forceFill([
                        'two_factor_secret' => null,
                        'two_factor_recovery_codes' => null,
                        'two_factor_confirmed_at' => null,
                    ])->save()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (AdminUser $record) => auth('admin')->id() !== $record->id),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAdminUsers::route('/'),
            'edit' => Pages\EditAdminUser::route('/{record}/edit'),
        ];
    }
}

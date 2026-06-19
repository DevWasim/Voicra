<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UserMemoryResource\Pages;
use App\Models\UserMemory;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * UserMemoryResource.
 *
 * Provides GDPR compliance view and bulk deletion for user memories in the admin panel.
 */
class UserMemoryResource extends Resource
{
    protected static ?string $model = UserMemory::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';
    protected static ?string $navigationGroup = 'System';
    protected static ?string $navigationLabel = 'User Memories';
    protected static ?string $modelLabel = 'User Memory';
    protected static ?string $pluralModelLabel = 'User Memories';
    protected static ?int $navigationSort = 15;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('memorial.deceased_name')
                    ->label('Memorial Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('memory_type')
                    ->label('Type')
                    ->badge()
                    ->searchable(),

                Tables\Columns\TextColumn::make('content')
                    ->label('Content Preview')
                    ->limit(80)
                    ->searchable(),

                Tables\Columns\TextColumn::make('importance')
                    ->label('Importance')
                    ->badge()
                    ->formatStateUsing(fn(float $state): string => round($state * 100) . '%')
                    ->color(fn(float $state): string => match (true) {
                        $state >= 0.80 => 'success',
                        $state >= 0.50 => 'warning',
                        default => 'danger',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Disable creation of memories via admin panel.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserMemories::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PlanUsageTable extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                User::query()
                    ->latest('last_active_at')
                    ->take(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('User'),
                Tables\Columns\TextColumn::make('plan')
                    ->label('Plan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst($state ?? 'memory'))
                    ->color(fn (?string $state) => match ($state) {
                        'voice' => 'warning',
                        'legacy' => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('monthly_conversation_count')
                    ->label('Conversations (Monthly)'),
                Tables\Columns\TextColumn::make('voice_storage_used_bytes')
                    ->label('Storage Used')
                    ->formatStateUsing(fn (int $state) => number_format($state / 1048576, 2) . ' MB'),
                Tables\Columns\TextColumn::make('plan_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst($state ?? 'active'))
                    ->color(fn (?string $state) => match ($state) {
                        'suspended' => 'danger',
                        default => 'success',
                    }),
            ])
            ->paginated(false);
    }
}

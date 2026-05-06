<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ActivityResource\Pages;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?string $navigationLabel = 'Audit Log';

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 80;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('audit-log.view') ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('Log ID')->sortable(),
                Tables\Columns\TextColumn::make('causer.name')->label('Causer')->placeholder('System'),
                Tables\Columns\TextColumn::make('causer.roles.0.name')->label('Role')->placeholder('System'),
                Tables\Columns\TextColumn::make('subject_type')->limit(32),
                Tables\Columns\TextColumn::make('subject_id')->copyable(),
                Tables\Columns\TextColumn::make('event')->badge()->placeholder('custom'),
                Tables\Columns\TextColumn::make('description')->label('Action')->searchable(),
                Tables\Columns\TextColumn::make('properties')->label('Changed properties')->formatStateUsing(fn ($state) => json_encode($state, JSON_PRETTY_PRINT))->wrap(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('event')->options(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
                Filter::make('subject_type')->form([Forms\Components\TextInput::make('subject_type')])
                    ->query(fn (Builder $query, array $data) => $query->when($data['subject_type'] ?? null, fn (Builder $query, $value) => $query->where('subject_type', 'like', '%' . $value . '%'))),
                Filter::make('created_between')
                    ->form([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))),
            ])
            ->actions([])
            ->bulkActions([
                Tables\Actions\BulkAction::make('exportCsv')
                    ->label('Export to CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn ($records) => response()->streamDownload(function () use ($records): void {
                        $handle = fopen('php://output', 'w');
                        fputcsv($handle, ['ID', 'Causer', 'Subject', 'Event', 'Description', 'Properties', 'Created At']);
                        foreach ($records as $record) {
                            fputcsv($handle, [$record->id, $record->causer?->name, $record->subject_type . ':' . $record->subject_id, $record->event, $record->description, json_encode($record->properties), $record->created_at]);
                        }
                        fclose($handle);
                    }, 'voicra-audit-log.csv')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivities::route('/'),
        ];
    }
}

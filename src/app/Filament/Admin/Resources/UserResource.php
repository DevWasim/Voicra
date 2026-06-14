<?php

namespace App\Filament\Admin\Resources;

use App\Events\PlanChanged;
use App\Filament\Admin\Resources\UserResource\Pages;
use App\Models\Plan;
use App\Models\PlatformMessage;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationGroup = 'People';

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Account')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->email()->required()->maxLength(255),
                    Forms\Components\TextInput::make('phone')->tel()->maxLength(50),
                    Forms\Components\TextInput::make('country')->maxLength(2),
                    Forms\Components\Select::make('subscription_tier')
                        ->options(['free' => 'Free', 'remembrance' => 'Remembrance', 'eternal' => 'Eternal'])
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->options(['active' => 'Active', 'suspended' => 'Suspended', 'pending_verification' => 'Pending Verification'])
                        ->required(),
                    Forms\Components\Toggle::make('free_access'),
                    Forms\Components\DateTimePicker::make('free_access_expires_at'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['personas', 'conversations']))
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\ImageColumn::make('avatar_path')->label('Avatar')->circular(),
                Tables\Columns\TextColumn::make('name')->label('Full name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('subscription_tier')
                    ->label('Plan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst($state ?? 'free'))
                    ->color(fn (?string $state) => match ($state) {
                        'remembrance' => 'warning',
                        'eternal' => 'primary',
                        default => 'gray',
                    })
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('plan_status')
                    ->label('Plan Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst($state ?? 'active'))
                    ->color(fn (?string $state) => match ($state) {
                        'suspended' => 'danger',
                        default => 'success',
                    })
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('monthly_conversation_count')
                    ->label('Convos This Month')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('voice_storage_used_bytes')
                    ->label('Storage Used')
                    ->formatStateUsing(fn (int $state) => number_format($state / 1048576, 2) . ' MB')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => str($state ?? 'active')->replace('_', ' ')->title())
                    ->color(fn (?string $state) => match ($state) {
                        'suspended' => 'danger',
                        'pending_verification' => 'warning',
                        default => 'success',
                    }),
                Tables\Columns\TextColumn::make('personas_count')->label('Personas')->sortable(),
                Tables\Columns\TextColumn::make('conversations_count')->label('Conversations')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->label('Registered')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('last_active_at')->since()->placeholder('Never'),
                Tables\Columns\TextColumn::make('country')->searchable(),
            ])
            ->filters([
                SelectFilter::make('subscription_tier')
                    ->label('Plan')
                    ->multiple()
                    ->options(['free' => 'Free', 'remembrance' => 'Remembrance', 'eternal' => 'Eternal']),
                SelectFilter::make('status')
                    ->options(['active' => 'Active', 'suspended' => 'Suspended', 'pending_verification' => 'Pending Verification']),
                Filter::make('registered_between')
                    ->form([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))),
                Filter::make('country')
                    ->form([Forms\Components\TextInput::make('country')->maxLength(2)])
                    ->query(fn (Builder $query, array $data) => $query->when($data['country'] ?? null, fn (Builder $query, $country) => $query->where('country', strtoupper($country)))),
                TernaryFilter::make('has_active_voice_clone')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('personas', fn (Builder $query) => $query->where('voice_clone_status', 'cloned')),
                        false: fn (Builder $query) => $query->whereDoesntHave('personas', fn (Builder $query) => $query->where('voice_clone_status', 'cloned')),
                    ),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('override_plan')
                    ->label('Assign Plan')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->modalDescription('Manually grant this user a plan. This immediately unlocks exactly the assigned plan\'s benefits in their account — no Paddle subscription required.')
                    ->form([
                        Forms\Components\Select::make('plan_slug')
                            ->label('Plan')
                            ->options(fn () => Plan::orderBy('sort_order')->pluck('name', 'slug')->toArray())
                            ->default(fn (User $record) => $record->subscription_tier)
                            ->required(),
                        Forms\Components\Select::make('subscription_status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'trialing' => 'Trialing',
                                'canceled' => 'Canceled',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->action(function (User $record, array $data): void {
                        $plan = Plan::where('slug', $data['plan_slug'])->first();

                        if (!$plan) {
                            Notification::make()->title('Plan not found.')->danger()->send();
                            return;
                        }

                        $isFree = in_array($plan->slug, ['free', 'memory'], true);

                        // Set the canonical fields the user panel actually reads
                        // (isPremium / getFeatureLimit / SubscriptionQuotaService).
                        $record->update([
                            'subscription_tier' => $plan->slug,
                            'current_plan_id' => $isFree ? null : $plan->id,
                            'subscription_status' => $isFree ? 'free' : $data['subscription_status'],
                            'subscription_ends_at' => null,
                            // Keep legacy columns in sync for any old references.
                            'plan' => $plan->slug,
                            'plan_status' => $data['subscription_status'],
                        ]);

                        event(new PlanChanged($record));
                        Notification::make()
                            ->title("Assigned the {$plan->name} plan to {$record->name}.")
                            ->body('Their account now has this plan\'s benefits.')
                            ->success()
                            ->send();
                    })
                    ->visible(fn () => auth('admin')->user()?->can('users.edit')),
                Tables\Actions\Action::make('message')
                    ->label('Message')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->form([
                        Forms\Components\TextInput::make('subject')->maxLength(255),
                        Forms\Components\Textarea::make('body')->required()->rows(5),
                    ])
                    ->action(function (User $record, array $data): void {
                        PlatformMessage::create([
                            'user_id' => $record->id,
                            'admin_user_id' => auth('admin')->id(),
                            'type' => 'support',
                            'subject' => $data['subject'] ?? null,
                            'body' => $data['body'],
                        ]);
                    })
                    ->visible(fn () => auth('admin')->user()?->can('users.view')),
                Tables\Actions\Action::make('suspend')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (User $record) => $record->update(['status' => 'suspended']))
                    ->visible(fn () => auth('admin')->user()?->can('users.edit')),
                Tables\Actions\Action::make('verify')
                    ->icon('heroicon-o-check-badge')
                    ->action(fn (User $record) => $record->forceFill(['email_verified_at' => now(), 'status' => 'active'])->save())
                    ->visible(fn () => auth('admin')->user()?->can('users.edit')),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('suspendSelected')
                    ->label('Suspend Selected')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['status' => 'suspended'])),
                Tables\Actions\BulkAction::make('verifyEmails')
                    ->label('Verify Email Manually')
                    ->icon('heroicon-o-check-badge')
                    ->action(fn (Collection $records) => $records->each(fn (User $user) => $user->forceFill(['email_verified_at' => now(), 'status' => 'active'])->save())),
                Tables\Actions\BulkAction::make('exportCsv')
                    ->label('Export CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Collection $records) => static::csvDownload($records)),
                Tables\Actions\DeleteBulkAction::make()
                    ->form([
                        Forms\Components\TextInput::make('confirmation')
                            ->label('Type DELETE PERMANENTLY')
                            ->required()
                            ->rules(['required', 'in:DELETE PERMANENTLY']),
                    ])
                    ->modalDescription('This permanently deletes selected users and cascades their memorial data.'),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Tabs::make('User Detail')
                ->tabs([
                    Infolists\Components\Tabs\Tab::make('Profile')
                        ->schema([
                            Infolists\Components\ImageEntry::make('avatar_path')->circular(),
                            Infolists\Components\TextEntry::make('name'),
                            Infolists\Components\TextEntry::make('email')->copyable(),
                            Infolists\Components\TextEntry::make('phone')->placeholder('Not provided'),
                            Infolists\Components\TextEntry::make('country')->placeholder('Unknown'),
                            Infolists\Components\TextEntry::make('timezone')->placeholder('Unknown'),
                            Infolists\Components\TextEntry::make('registration_ip')->copyable(),
                            Infolists\Components\TextEntry::make('email_verified_at')->dateTime()->badge(),
                            Infolists\Components\IconEntry::make('two_factor_enabled')->boolean(),
                            Infolists\Components\TextEntry::make('last_login_ip')->copyable(),
                            Infolists\Components\TextEntry::make('last_login_at')->dateTime(),
                            Infolists\Components\TextEntry::make('login_count'),
                        ])->columns(3),
                    Infolists\Components\Tabs\Tab::make('Personas')
                        ->schema([
                            Infolists\Components\RepeatableEntry::make('personas')
                                ->schema([
                                    Infolists\Components\TextEntry::make('name'),
                                    Infolists\Components\TextEntry::make('relationship')->badge(),
                                    Infolists\Components\TextEntry::make('status')->badge(),
                                    Infolists\Components\TextEntry::make('voice_clone_status')->badge(),
                                    Infolists\Components\TextEntry::make('memoryChunks_count')->label('Memory chunks')->state(fn ($record) => $record->memoryChunks()->count()),
                                    Infolists\Components\TextEntry::make('confidence_score_average')->numeric(2),
                                ])->columns(3),
                        ]),
                    Infolists\Components\Tabs\Tab::make('Subscription')
                        ->schema([
                            Infolists\Components\TextEntry::make('subscription_tier')->label('Plan')->badge(),
                            Infolists\Components\TextEntry::make('subscription_status')->label('Status')->badge(),
                            Infolists\Components\TextEntry::make('currentPlan.name')->label('Assigned plan')->placeholder('None'),
                            Infolists\Components\TextEntry::make('subscription_ends_at')->label('Ends / renews')->dateTime()->placeholder('—'),
                            Infolists\Components\TextEntry::make('conversations_this_month')->label('Conversations this month'),
                            Infolists\Components\IconEntry::make('free_access')->label('Admin free access')->boolean(),
                            Infolists\Components\TextEntry::make('free_access_expires_at')->dateTime()->placeholder('—'),
                        ])->columns(3),
                    Infolists\Components\Tabs\Tab::make('Conversations')
                        ->schema([
                            Infolists\Components\RepeatableEntry::make('conversations')
                                ->schema([
                                    Infolists\Components\TextEntry::make('persona.name')->label('Persona'),
                                    Infolists\Components\TextEntry::make('message_count'),
                                    Infolists\Components\TextEntry::make('last_message_preview')->limit(80),
                                    Infolists\Components\IconEntry::make('flagged')->boolean(),
                                    Infolists\Components\TextEntry::make('created_at')->dateTime(),
                                ])->columns(5),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function csvDownload(Collection $records)
    {
        return response()->streamDownload(function () use ($records): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Name', 'Email', 'Plan', 'Status', 'Personas', 'Conversations', 'Country', 'Registered']);
            foreach ($records as $record) {
                fputcsv($handle, [
                    $record->id,
                    $record->name,
                    $record->email,
                    $record->subscription_tier,
                    $record->status,
                    $record->personas()->count(),
                    $record->conversations()->count(),
                    $record->country,
                    optional($record->created_at)->toIso8601String(),
                ]);
            }
            fclose($handle);
        }, 'voicra-users.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}

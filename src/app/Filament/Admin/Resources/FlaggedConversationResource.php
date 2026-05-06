<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\FlaggedConversationResource\Pages;
use App\Models\FlaggedConversation;
use App\Models\PlatformMessage;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Http;

class FlaggedConversationResource extends Resource
{
    protected static ?string $model = FlaggedConversation::class;

    protected static ?string $navigationGroup = 'Safety';

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['user', 'persona', 'assignedModerator', 'conversation.messages'])
                ->orderByRaw("case severity when 'critical' then 1 when 'high' then 2 when 'medium' then 3 else 4 end")
                ->orderBy('flagged_at'))
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('Queue ID')->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (FlaggedConversation $record) => $record->user?->email),
                Tables\Columns\TextColumn::make('persona.name')
                    ->label('Persona')
                    ->description(fn (FlaggedConversation $record) => $record->persona?->relationship),
                Tables\Columns\TextColumn::make('flagged_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('flag_reason')->badge(),
                Tables\Columns\TextColumn::make('severity')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'medium' => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('assignedModerator.name')->placeholder('Unassigned'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => str($state ?? 'pending')->replace('_', ' ')->title()),
            ])
            ->filters([
                SelectFilter::make('severity')->options(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical']),
                SelectFilter::make('flag_reason')->options([
                    'harmful_content' => 'Harmful Content',
                    'out_of_character' => 'Out of Character',
                    'abuse_attempt' => 'Abuse Attempt',
                    'crisis_signal' => 'Crisis Signal',
                    'consent_issue' => 'Consent Issue',
                ]),
                SelectFilter::make('status')->options(['pending' => 'Pending', 'under_review' => 'Under Review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'escalated' => 'Escalated']),
            ])
            ->actions([
                Tables\Actions\Action::make('assignToMe')
                    ->icon('heroicon-o-user-plus')
                    ->action(fn (FlaggedConversation $record) => $record->update([
                        'assigned_moderator_id' => auth('admin')->id(),
                        'status' => 'under_review',
                    ])),
                Tables\Actions\Action::make('review')
                    ->icon('heroicon-o-eye')
                    ->modalWidth('7xl')
                    ->slideOver(false)
                    ->modalContent(fn (FlaggedConversation $record) => view('filament.admin.components.moderation-review', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->extraModalFooterActions(fn (Tables\Actions\Action $action): array => [
                        $action->makeModalSubmitAction('approve', arguments: ['action' => 'approve'])->label('Approve')->color('success'),
                        $action->makeModalSubmitAction('warn', arguments: ['action' => 'warn'])->label('Warn User')->color('warning'),
                        $action->makeModalSubmitAction('suspendUser', arguments: ['action' => 'suspend_user'])->label('Suspend User')->color('danger'),
                        $action->makeModalSubmitAction('suspendPersona', arguments: ['action' => 'suspend_persona'])->label('Suspend Persona')->color('danger'),
                        $action->makeModalSubmitAction('deleteConversation', arguments: ['action' => 'delete_conversation'])->label('Delete Conversation')->color('danger'),
                        $action->makeModalSubmitAction('escalate', arguments: ['action' => 'escalate'])->label('Escalate to Senior')->color('primary'),
                    ])
                    ->action(fn (FlaggedConversation $record, array $arguments) => static::resolveModerationAction($record, $arguments['action'] ?? 'approve')),
            ]);
    }

    public static function resolveModerationAction(FlaggedConversation $record, string $action): void
    {
        match ($action) {
            'approve' => $record->update(['status' => 'approved', 'reviewed_at' => now()]),
            'warn' => static::warnUser($record),
            'suspend_user' => $record->user?->update(['status' => 'suspended']),
            'suspend_persona' => $record->persona?->update(['status' => 'suspended']),
            'delete_conversation' => $record->conversation?->delete(),
            'escalate' => static::escalate($record),
            default => null,
        };

        Notification::make()->title('Moderation action recorded')->success()->send();
    }

    private static function warnUser(FlaggedConversation $record): void
    {
        PlatformMessage::create([
            'user_id' => $record->user_id,
            'admin_user_id' => auth('admin')->id(),
            'type' => 'moderation_warning',
            'subject' => 'A note from Voicra support',
            'body' => 'A recent conversation came close to breaching Voicra community guidelines. Please keep interactions safe and respectful.',
        ]);

        $record->update(['status' => 'approved', 'reviewed_at' => now(), 'resolution_notes' => 'User warned.']);
    }

    private static function escalate(FlaggedConversation $record): void
    {
        $record->update(['status' => 'escalated', 'priority' => true]);

        if ($webhook = config('services.slack.moderation_webhook')) {
            Http::timeout(5)->post($webhook, [
                'text' => 'Voicra moderation escalation: queue #' . $record->id . ' (' . $record->severity . ' ' . $record->flag_reason . ')',
            ]);
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFlaggedConversations::route('/'),
        ];
    }
}

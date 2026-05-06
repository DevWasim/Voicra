<?php

namespace App\Filament\Admin\Pages;

use App\Models\Conversation;
use App\Models\FlaggedConversation;
use App\Models\GriefResource;
use App\Models\PlatformMessage;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class CrisisIntervention extends Page
{
    protected static ?string $navigationGroup = 'Safety';

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = 'Crisis Panel';

    protected static ?int $navigationSort = 11;

    protected static string $view = 'filament.admin.pages.crisis-intervention';

    protected static ?string $pollingInterval = '30s';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->hasAnyRole(['Super Admin', 'Operations Manager']) ?? false;
    }

    public function entries(): Collection
    {
        return Conversation::query()
            ->with(['user', 'persona', 'messages' => fn ($query) => $query->latest()->limit(3)])
            ->whereNotNull('crisis_detected_at')
            ->whereNull('crisis_false_positive_at')
            ->where('crisis_detected_at', '>=', now()->subDay())
            ->latest('crisis_detected_at')
            ->get();
    }

    public function sendWelfareResource(string $conversationId): void
    {
        $conversation = Conversation::with('user')->findOrFail($conversationId);
        $resources = GriefResource::query()->where('is_active', true)->orderBy('display_order')->limit(5)->get();
        $links = $resources->map(fn (GriefResource $resource) => $resource->title . ': ' . $resource->url_or_phone)->implode("\n");

        PlatformMessage::create([
            'user_id' => $conversation->user_id,
            'admin_user_id' => auth('admin')->id(),
            'type' => 'welfare_resource',
            'subject' => 'Support resources from Voicra',
            'body' => "We noticed you might be going through something difficult. You're not alone - here are some resources that can help.\n\n" . $links,
        ]);

        Notification::make()->title('Welfare resource sent')->success()->send();
    }

    public function flagForReview(string $conversationId): void
    {
        $conversation = Conversation::findOrFail($conversationId);

        FlaggedConversation::firstOrCreate(
            ['conversation_id' => $conversation->id, 'flag_reason' => 'crisis_signal'],
            [
                'user_id' => $conversation->user_id,
                'persona_id' => $conversation->persona_id,
                'severity' => 'critical',
                'confidence_score' => 1,
                'status' => 'pending',
                'priority' => true,
                'flagged_at' => now(),
            ],
        );

        $conversation->update([
            'flagged' => true,
            'flag_reason' => 'crisis_signal',
            'flag_severity' => 'critical',
            'review_status' => 'pending',
            'flagged_at' => now(),
        ]);

        Notification::make()->title('Conversation added to critical review queue')->success()->send();
    }

    public function falsePositive(string $conversationId): void
    {
        Conversation::whereKey($conversationId)->update(['crisis_false_positive_at' => now()]);

        Notification::make()->title('Marked false positive')->success()->send();
    }
}

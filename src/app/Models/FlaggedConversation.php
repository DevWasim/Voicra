<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlaggedConversation extends Model
{
    protected $fillable = [
        'conversation_id',
        'user_id',
        'persona_id',
        'highlighted_message_id',
        'flag_reason',
        'severity',
        'confidence_score',
        'assigned_moderator_id',
        'status',
        'priority',
        'flagged_at',
        'reviewed_at',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'confidence_score' => 'float',
            'priority' => 'boolean',
            'flagged_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    public function highlightedMessage(): BelongsTo
    {
        return $this->belongsTo(ConversationMessage::class, 'highlighted_message_id');
    }

    public function assignedModerator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'assigned_moderator_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'persona_id',
        'started_at',
        'ended_at',
        'message_count',
        'session_number',
        'flagged',
        'flag_reason',
        'flag_severity',
        'moderation_confidence',
        'review_status',
        'flagged_at',
        'last_message_preview',
        'confidence_score_average',
        'crisis_detected_at',
        'crisis_trigger_excerpt',
        'crisis_false_positive_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'message_count' => 'integer',
        'session_number' => 'integer',
        'flagged' => 'boolean',
        'moderation_confidence' => 'float',
        'flagged_at' => 'datetime',
        'confidence_score_average' => 'float',
        'crisis_detected_at' => 'datetime',
        'crisis_false_positive_at' => 'datetime',
    ];

    // ─── Relationships ──────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class)->orderBy('created_at');
    }

    public function flaggedQueueItem(): HasMany
    {
        return $this->hasMany(FlaggedConversation::class);
    }

    // ─── Scopes ─────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->whereNull('ended_at');
    }

    // ─── Helpers ────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }

    public function durationMinutes(): int
    {
        $end = $this->ended_at ?? now();
        return (int) $this->started_at->diffInMinutes($end);
    }

    public function end(): void
    {
        $this->update([
            'ended_at' => now(),
            'message_count' => $this->messages()->count(),
        ]);
    }
}

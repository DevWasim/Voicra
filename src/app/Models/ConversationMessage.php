<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationMessage extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'conversation_id',
        'role',
        'message_type',
        'content',
        'audio_path',
        'audio_url',
        'audio_duration_seconds',
        'confidence_score',
        'chunks_used',
        'retrieved_chunk_ids',
        'flagged',
        'system_prompt_snapshot',
        'moderation_metadata',
    ];

    protected $casts = [
        'confidence_score' => 'float',
        'chunks_used' => 'integer',
        'retrieved_chunk_ids' => 'array',
        'flagged' => 'boolean',
        'moderation_metadata' => 'array',
        'audio_duration_seconds' => 'float',
    ];

    // ─── Relationships ──────────────────────────────────

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    // ─── Helpers ────────────────────────────────────────

    public function isFromUser(): bool
    {
        return $this->role === 'user';
    }

    public function isFromPersona(): bool
    {
        return $this->role === 'persona';
    }

    public function hasAudio(): bool
    {
        return !empty($this->audio_path);
    }

    /**
     * Get confidence level label for the UI badge.
     */
    public function getConfidenceLevel(): string
    {
        if ($this->confidence_score === null) {
            return 'unknown';
        }

        if ($this->confidence_score >= 0.75) {
            return 'high';    // green badge
        }

        if ($this->confidence_score >= 0.50) {
            return 'medium';  // amber badge
        }

        return 'low';         // red badge
    }

    /**
     * Get the confidence color for CSS classes.
     */
    public function getConfidenceColor(): string
    {
        return match ($this->getConfidenceLevel()) {
            'high' => '#8fada8',   // sage (healing)
            'medium' => '#c9956c', // rose gold (grief)
            'low' => '#e74c3c',    // red (warning)
            default => '#666',
        };
    }
}

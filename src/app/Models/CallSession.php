<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CallSession
 *
 * Tracks Live Call Mode sessions between a user and a persona.
 * Records duration, turns, token/character usage, and average confidence
 * for admin panel cost tracking and analytics.
 */
class CallSession extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'persona_id',
        'conversation_id',
        'started_at',
        'ended_at',
        'total_turns',
        'total_audio_seconds_user',
        'total_audio_seconds_ai',
        'ai_tokens_used',
        'elevenlabs_characters_used',
        'confidence_average',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'total_turns' => 'integer',
        'total_audio_seconds_user' => 'float',
        'total_audio_seconds_ai' => 'float',
        'ai_tokens_used' => 'integer',
        'elevenlabs_characters_used' => 'integer',
        'confidence_average' => 'float',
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

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    // ─── Helpers ────────────────────────────────────────

    public function durationSeconds(): float
    {
        $end = $this->ended_at ?? now();
        return $this->started_at->diffInSeconds($end);
    }

    public function durationFormatted(): string
    {
        $seconds = (int) $this->durationSeconds();
        $minutes = intdiv($seconds, 60);
        $secs = $seconds % 60;

        return sprintf('%d:%02d', $minutes, $secs);
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }

    public function end(): void
    {
        $this->update(['ended_at' => now()]);
    }
}

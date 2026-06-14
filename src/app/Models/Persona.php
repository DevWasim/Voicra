<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Persona extends Model
{
    use HasFactory, HasUuids, LogsActivity, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'relationship',
        'date_of_birth',
        'date_of_death',
        'profile_photo_path',
        'eleven_voice_id',
        'embedding_model',
        'personality_summary',
        'memory_confidence_threshold',
        'consent_verified',
        'consent_verified_at',
        'status',
        'voice_clone_status',
        'storage_bytes',
        'confidence_score_average',
        'last_conversation_at',
        'deceased_phone',
        'deceased_display_name',
        'response_style',
        'voice_status',
        'clone_progress',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'date_of_death' => 'date',
        'memory_confidence_threshold' => 'float',
        'consent_verified' => 'boolean',
        'consent_verified_at' => 'datetime',
        'storage_bytes' => 'integer',
        'confidence_score_average' => 'float',
        'last_conversation_at' => 'datetime',
        'clone_progress' => 'integer',
    ];

    // Phased voice lifecycle states (voice_status column).
    public const VOICE_CLONING = 'cloning';
    public const VOICE_READY_BASIC = 'ready_basic';
    public const VOICE_ENHANCING = 'enhancing';
    public const VOICE_READY = 'ready';
    public const VOICE_FAILED = 'failed';

    // ─── Relationships ──────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memoryChunks(): HasMany
    {
        return $this->hasMany(MemoryChunk::class);
    }

    public function audioSamples(): HasMany
    {
        return $this->hasMany(AudioSample::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function consentVerification(): HasOne
    {
        return $this->hasOne(ConsentVerification::class);
    }

    // ─── Scopes ─────────────────────────────────────────

    public function scopeReady($query)
    {
        return $query->where('status', 'ready');
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    // ─── Helpers ────────────────────────────────────────

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function hasVoice(): bool
    {
        return ! empty($this->eleven_voice_id);
    }

    public function isVoiceEnhancing(): bool
    {
        return $this->voice_status === self::VOICE_ENHANCING;
    }

    public function isVoiceUsable(): bool
    {
        return $this->hasVoice() && in_array($this->voice_status, [
            self::VOICE_READY_BASIC,
            self::VOICE_ENHANCING,
            self::VOICE_READY,
        ], true);
    }

    public function hasConsent(): bool
    {
        return $this->consent_verified && $this->consent_verified_at !== null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('people');
    }

    public function getMemoryChunkCount(): int
    {
        return $this->memoryChunks()->count();
    }

    public function getTranscribedAudioCount(): int
    {
        return $this->audioSamples()->where('status', 'transcribed')->count();
    }

    /**
     * Check if the persona matches a given sender name or phone number.
     */
    public function matchesSender(string $sender): bool
    {
        $sender = trim(strtolower($sender));
        $matches = [
            strtolower($this->name ?? ''),
            strtolower($this->deceased_display_name ?? ''),
            strtolower($this->deceased_phone ?? ''),
        ];

        return in_array($sender, array_filter($matches));
    }
}

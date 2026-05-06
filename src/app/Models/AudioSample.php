<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AudioSample extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'persona_id',
        'original_filename',
        'storage_path',
        'format',
        'file_size_bytes',
        'duration_seconds',
        'transcription_text',
        'low_confidence_segments',
        'whisper_confidence',
        'quality_score',
        'status',
        'error_message',
    ];

    protected $casts = [
        'duration_seconds' => 'float',
        'whisper_confidence' => 'float',
        'file_size_bytes' => 'integer',
        'low_confidence_segments' => 'array',
    ];

    // ─── Relationships ──────────────────────────────────

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    // ─── Helpers ────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isTranscribed(): bool
    {
        return $this->status === 'transcribed';
    }

    public function isCloned(): bool
    {
        return $this->status === 'cloned';
    }

    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function passesQualityCheck(): bool
    {
        return $this->whisper_confidence >= config('voicra.whisper.min_confidence', 0.72)
            && $this->duration_seconds >= config('voicra.whisper.min_duration', 45);
    }
}

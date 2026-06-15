<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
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
        'duration_seconds',
        'confidence_score',
        'speech_recognition_confidence',
        'chunks_used',
        'retrieved_chunk_ids',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'confidence_score' => 'float',
        'speech_recognition_confidence' => 'float',
        'audio_duration_seconds' => 'float',
        'chunks_used' => 'integer',
        'retrieved_chunk_ids' => 'array',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Human-readable confidence level derived from the confidence score.
     *
     * The score is a float in the 0..1 range produced by the RAG pipeline.
     * Messages without a score (e.g. user messages) are treated as 'unknown'.
     */
    public function getConfidenceLevel(): string
    {
        if ($this->confidence_score === null) {
            return 'unknown';
        }

        return match (true) {
            $this->confidence_score >= 0.75 => 'high',
            $this->confidence_score >= 0.45 => 'medium',
            default => 'low',
        };
    }

    /**
     * Tailwind-friendly colour token matching the confidence level.
     * Used by the chat UI to render the confidence indicator.
     */
    public function getConfidenceColor(): string
    {
        return match ($this->getConfidenceLevel()) {
            'high' => 'green',
            'medium' => 'yellow',
            'low' => 'red',
            default => 'gray',
        };
    }
}

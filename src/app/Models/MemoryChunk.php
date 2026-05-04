<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemoryChunk extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'persona_id',
        'source_type',
        'raw_text',
        'embedding',
        'metadata',
        'token_count',
    ];

    protected $casts = [
        'metadata' => 'array',
        'token_count' => 'integer',
    ];

    /**
     * The embedding is stored as a pgvector type.
     * We handle it as a string representation for queries.
     */
    protected $hidden = ['embedding'];

    // ─── Relationships ──────────────────────────────────

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    // ─── Scopes ─────────────────────────────────────────

    public function scopeForPersona($query, string $personaId)
    {
        return $query->where('persona_id', $personaId);
    }

    public function scopeFromSource($query, string $sourceType)
    {
        return $query->where('source_type', $sourceType);
    }

    /**
     * Find nearest neighbors by cosine similarity.
     *
     * @param string $personaId
     * @param array  $queryEmbedding  1536-float vector
     * @param int    $limit
     * @return \Illuminate\Support\Collection
     */
    public static function nearestNeighbors(string $personaId, array $queryEmbedding, int $limit = 8)
    {
        $vectorString = '[' . implode(',', $queryEmbedding) . ']';

        return static::selectRaw("
                *,
                1 - (embedding <=> ?) as similarity
            ", [$vectorString])
            ->where('persona_id', $personaId)
            ->orderByRaw('embedding <=> ?', [$vectorString])
            ->limit($limit)
            ->get();
    }

    // ─── Helpers ────────────────────────────────────────

    /**
     * Set the embedding from a float array.
     */
    public function setEmbeddingFromArray(array $vector): void
    {
        $this->attributes['embedding'] = '[' . implode(',', $vector) . ']';
    }

    /**
     * Get timestamp from metadata if available.
     */
    public function getTimestamp(): ?string
    {
        return $this->metadata['timestamp'] ?? null;
    }

    /**
     * Get the sender name from metadata.
     */
    public function getSender(): ?string
    {
        return $this->metadata['sender'] ?? null;
    }

    /**
     * Get the platform from metadata.
     */
    public function getPlatform(): ?string
    {
        return $this->metadata['platform'] ?? null;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserMemory Model.
 *
 * Represents an atomic fact remembered about the user.
 * Encrypted at rest for security and privacy.
 */
class UserMemory extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_memories';

    /**
     * Locked fillable array.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'memorial_id',
        'conversation_id',
        'memory_type',
        'content',
        'importance',
        'embedding',
    ];

    /**
     * Hidden fields from serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'embedding',
    ];

    /**
     * Cast attributes.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'encrypted',
            'importance' => 'float',
        ];
    }

    /**
     * Allowed memory types.
     */
    public const ALLOWED_TYPES = [
        'personal_fact',
        'preference',
        'emotional_context',
        'relationship',
        'life_event',
    ];

    /**
     * Scope query to a specific user and memorial pair.
     *
     * SECURITY: This guarantees data isolation at the ORM query builder layer.
     */
    public function scopeForUser(Builder $query, int $userId, $memorialId): Builder
    {
        return $query->where('user_id', $userId)->where('memorial_id', $memorialId);
    }

    /**
     * Get the owning user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the associated memorial.
     */
    public function memorial(): BelongsTo
    {
        return $this->belongsTo(Memorial::class, 'memorial_id');
    }

    /**
     * Get the originating conversation.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Set the embedding attribute from an array of floats.
     *
     * Converts a PHP array of floats to Pgvector string format '[0.1,0.2,...]'.
     */
    public function setEmbeddingAttribute(string|array|null $value): void
    {
        if (is_array($value)) {
            $this->attributes['embedding'] = '[' . implode(',', $value) . ']';
        } else {
            $this->attributes['embedding'] = $value;
        }
    }
}

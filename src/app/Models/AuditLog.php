<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'persona_id',
        'conversation_id',
        'action',
        'metadata',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    // ─── Factory Methods ────────────────────────────────

    public static function record(
        string $action,
        ?int $userId = null,
        ?string $personaId = null,
        ?string $conversationId = null,
        array $metadata = [],
        ?string $ipAddress = null
    ): static {
        return static::create([
            'user_id' => $userId,
            'persona_id' => $personaId,
            'conversation_id' => $conversationId,
            'action' => $action,
            'metadata' => $metadata,
            'ip_address' => $ipAddress ?? request()->ip(),
            'created_at' => now(),
        ]);
    }

    // ─── Scopes ─────────────────────────────────────────

    /**
     * Scope to records within the retention period (default 90 days).
     */
    public function scopeWithinRetention($query, int $days = null)
    {
        $days = $days ?? config('voicra.audit_retention_days', 90);
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}

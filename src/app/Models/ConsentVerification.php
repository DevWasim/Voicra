<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsentVerification extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'persona_id',
        'deceased_first_name',
        'next_of_kin_confirmed',
        'ai_understanding_confirmed',
        'accuracy_disclaimer_confirmed',
        'ethics_policy_confirmed',
        'ip_address',
        'user_agent',
        'consent_document_version_hash',
        'verified_at',
    ];

    protected $casts = [
        'next_of_kin_confirmed' => 'boolean',
        'ai_understanding_confirmed' => 'boolean',
        'accuracy_disclaimer_confirmed' => 'boolean',
        'ethics_policy_confirmed' => 'boolean',
        'verified_at' => 'datetime',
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

    // ─── Helpers ────────────────────────────────────────

    public function isFullyVerified(): bool
    {
        return $this->next_of_kin_confirmed
            && $this->ai_understanding_confirmed
            && $this->accuracy_disclaimer_confirmed
            && $this->ethics_policy_confirmed;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class ProtectedVoiceSample extends Model
{
    use HasFactory, HasUuids, LogsActivity;

    public const CATEGORY_POLITICIAN = 'politician';
    public const CATEGORY_CELEBRITY = 'celebrity';
    public const CATEGORY_PUBLIC_FIGURE = 'public_figure';
    public const CATEGORY_MUSICIAN = 'musician';
    public const CATEGORY_ACTOR = 'actor';
    public const CATEGORY_INFLUENCER = 'influencer';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_POLITICIAN => 'Politician',
        self::CATEGORY_CELEBRITY => 'Celebrity',
        self::CATEGORY_PUBLIC_FIGURE => 'Public Figure',
        self::CATEGORY_MUSICIAN => 'Musician',
        self::CATEGORY_ACTOR => 'Actor',
        self::CATEGORY_INFLUENCER => 'Influencer',
        self::CATEGORY_OTHER => 'Other',
    ];

    protected $fillable = [
        'celebrity_name',
        'category',
        'storage_path',
        'audio_hash',
        'voice_embedding',
        'similarity_threshold',
        'source',
        'notes',
        'is_active',
        'verified_at',
        'uploaded_by',
    ];

    protected $casts = [
        'voice_embedding' => 'array',
        'similarity_threshold' => 'float',
        'is_active' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'uploaded_by');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null && $this->is_active;
    }

    public function activate(): void
    {
        $this->update(['is_active' => true]);
    }

    public function deactivate(): void
    {
        $this->update(['is_active' => false]);
    }

    public function verify(): void
    {
        $this->update(['verified_at' => now()]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('protected_voice');
    }

    public static function getActiveSamples()
    {
        return self::where('is_active', true)
            ->whereNotNull('verified_at')
            ->where('voice_embedding', '!=', null);
    }
}
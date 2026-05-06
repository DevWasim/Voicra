<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'slug',
        'display_name',
        'monthly_price_usd',
        'annual_price_usd',
        'persona_limit',
        'conversation_limit_per_month',
        'audio_sample_limit',
        'max_voice_clone_duration_seconds',
        'features',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price_usd' => 'decimal:2',
            'annual_price_usd' => 'decimal:2',
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiUsageLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'persona_id',
        'conversation_id',
        'service',
        'operation',
        'input_tokens',
        'output_tokens',
        'characters_synthesized',
        'audio_seconds',
        'estimated_cost_usd',
        'api_response_time_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'characters_synthesized' => 'integer',
            'audio_seconds' => 'integer',
            'estimated_cost_usd' => 'decimal:6',
            'api_response_time_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ApiUsageLog $log): void {
            if ((float) $log->estimated_cost_usd > 0) {
                return;
            }

            $log->estimated_cost_usd = match ($log->service) {
                'claude' => (($log->input_tokens ?? 0) + ($log->output_tokens ?? 0)) * 0.000003,
                'elevenlabs' => ($log->characters_synthesized ?? 0) * 0.00003,
                'openai' => (($log->input_tokens ?? 0) + ($log->output_tokens ?? 0)) * 0.0000001,
                default => 0,
            };
        });
    }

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
}

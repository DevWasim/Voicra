<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PaddleWebhookEvent
 *
 * Stores every Paddle webhook event ID for idempotent processing.
 * Before processing any webhook, check isProcessed() to skip duplicates.
 * After successful processing, call markProcessed().
 *
 * This ensures that even if Paddle retries a webhook delivery,
 * Voicra will never double-process a subscription state change.
 */
class PaddleWebhookEvent extends Model
{
    protected $table = 'paddle_webhook_events';

    protected $fillable = [
        'paddle_event_id',
        'event_type',
        'payload',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * Check if an event has already been processed.
     */
    public static function isProcessed(string $eventId): bool
    {
        return static::where('paddle_event_id', $eventId)
            ->whereNotNull('processed_at')
            ->exists();
    }

    /**
     * Record a new event and mark it as processed.
     */
    public static function recordAndMark(string $eventId, string $eventType, array $payload): self
    {
        return static::updateOrCreate(
            ['paddle_event_id' => $eventId],
            [
                'event_type' => $eventType,
                'payload' => $payload,
                'processed_at' => now(),
            ]
        );
    }

    /**
     * Record an event without marking as processed (for pre-processing stage).
     */
    public static function recordPending(string $eventId, string $eventType, array $payload): self
    {
        return static::firstOrCreate(
            ['paddle_event_id' => $eventId],
            [
                'event_type' => $eventType,
                'payload' => $payload,
            ]
        );
    }

    /**
     * Mark an existing event as processed.
     */
    public static function markProcessed(string $eventId): void
    {
        static::where('paddle_event_id', $eventId)
            ->update(['processed_at' => now()]);
    }
}

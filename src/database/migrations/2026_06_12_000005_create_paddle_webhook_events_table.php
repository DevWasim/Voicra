<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create paddle_webhook_events table for idempotent webhook processing.
     * Every Paddle event ID is recorded here to prevent duplicate processing.
     */
    public function up(): void
    {
        Schema::create('paddle_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('paddle_event_id')->unique();
            $table->string('event_type');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paddle_webhook_events');
    }
};

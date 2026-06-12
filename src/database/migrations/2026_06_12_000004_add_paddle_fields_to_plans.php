<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Paddle-specific fields to plans table.
     * Plans become the single source of truth for Paddle price IDs and feature limits.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // Paddle price IDs — the Plan model is the ONLY place these are stored
            $table->string('paddle_price_id_monthly')->nullable()->after('annual_price');
            $table->string('paddle_price_id_yearly')->nullable()->after('paddle_price_id_monthly');

            // Feature limits — enforced by middleware and User model helpers
            $table->unsignedInteger('max_personas')->nullable()->after('paddle_price_id_yearly');
            $table->unsignedInteger('max_voice_minutes')->nullable()->after('max_personas');
            $table->unsignedInteger('trial_days')->default(0)->after('max_voice_minutes');

            // Description for public pricing page
            $table->text('description')->nullable()->after('tagline');

            // Drop Stripe-specific payment link columns
            if (Schema::hasColumn('plans', 'payment_link_monthly')) {
                $table->dropColumn('payment_link_monthly');
            }
            if (Schema::hasColumn('plans', 'payment_link_annual')) {
                $table->dropColumn('payment_link_annual');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'paddle_price_id_monthly',
                'paddle_price_id_yearly',
                'max_personas',
                'max_voice_minutes',
                'trial_days',
                'description',
            ]);

            $table->string('payment_link_monthly')->nullable();
            $table->string('payment_link_annual')->nullable();
        });
    }
};

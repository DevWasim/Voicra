<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Recreate subscriptions table for Paddle Cashier schema.
     * Paddle uses paddle_id (not stripe_id) and a different status field set.
     */
    public function up(): void
    {
        Schema::dropIfExists('subscription_items'); // Doesn't have foreign keys pointing to it

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'stripe_status']);
            $table->dropColumn(['stripe_id', 'stripe_status', 'stripe_price']);
            
            $table->renameColumn('user_id', 'billable_id');
            $table->string('billable_type')->default('App\\\Models\\\User')->after('id'); // Escape backslashes for class name

            $table->string('paddle_id')->unique()->after('type');
            $table->string('status')->after('paddle_id');
            $table->timestamp('paused_at')->nullable()->after('trial_ends_at');

            $table->index(['billable_id', 'billable_type']);
            $table->index(['billable_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['billable_id', 'status']);
            $table->dropIndex(['billable_id', 'billable_type']);
            $table->dropColumn(['paddle_id', 'status', 'paused_at', 'billable_type']);
            $table->renameColumn('billable_id', 'user_id');

            $table->string('stripe_id')->unique();
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();

            $table->index(['user_id', 'stripe_status']);
        });
    }
};

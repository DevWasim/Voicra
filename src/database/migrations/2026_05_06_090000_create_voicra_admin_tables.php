<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->text('two_factor_secret')->nullable();
            $table->json('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('role')->default('Support Agent');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('admin_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invited_by_admin_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role')->default('Support Agent');
            $table->string('token_hash')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable()->after('password');
            $table->string('phone')->nullable()->after('email');
            $table->string('country', 2)->nullable()->after('phone');
            $table->string('timezone')->nullable()->after('country');
            $table->string('registration_ip', 45)->nullable()->after('timezone');
            $table->string('status')->default('active')->after('subscription_tier')->index();
            $table->boolean('two_factor_enabled')->default(false)->after('status');
            $table->timestamp('last_login_at')->nullable()->after('subscription_expires_at');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->unsignedInteger('login_count')->default(0)->after('last_login_ip');
            $table->timestamp('last_active_at')->nullable()->after('login_count');
            $table->boolean('free_access')->default(false)->after('last_active_at');
            $table->timestamp('free_access_expires_at')->nullable()->after('free_access');
        });

        Schema::table('personas', function (Blueprint $table): void {
            $table->string('status')->default('draft')->change();
            $table->string('voice_clone_status')->default('pending')->after('status')->index();
            $table->unsignedBigInteger('storage_bytes')->default(0)->after('voice_clone_status');
            $table->decimal('confidence_score_average', 5, 4)->nullable()->after('storage_bytes');
            $table->timestamp('last_conversation_at')->nullable()->after('confidence_score_average');
        });

        Schema::table('audio_samples', function (Blueprint $table): void {
            $table->string('format')->nullable()->after('storage_path');
            $table->unsignedBigInteger('file_size_bytes')->default(0)->after('format');
            $table->json('low_confidence_segments')->nullable()->after('transcription_text');
        });

        Schema::table('consent_verifications', function (Blueprint $table): void {
            $table->string('consent_document_version_hash')->nullable()->after('user_agent');
        });

        Schema::table('conversations', function (Blueprint $table): void {
            $table->boolean('flagged')->default(false)->after('session_number')->index();
            $table->string('flag_reason')->nullable()->after('flagged')->index();
            $table->string('flag_severity')->nullable()->after('flag_reason')->index();
            $table->decimal('moderation_confidence', 5, 4)->nullable()->after('flag_severity');
            $table->string('review_status')->nullable()->after('moderation_confidence')->index();
            $table->timestamp('flagged_at')->nullable()->after('review_status');
            $table->text('last_message_preview')->nullable()->after('flagged_at');
            $table->decimal('confidence_score_average', 5, 4)->nullable()->after('last_message_preview');
            $table->timestamp('crisis_detected_at')->nullable()->after('confidence_score_average')->index();
            $table->text('crisis_trigger_excerpt')->nullable()->after('crisis_detected_at');
            $table->timestamp('crisis_false_positive_at')->nullable()->after('crisis_trigger_excerpt');
        });

        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->boolean('flagged')->default(false)->after('retrieved_chunk_ids');
            $table->text('system_prompt_snapshot')->nullable()->after('flagged');
            $table->json('moderation_metadata')->nullable()->after('system_prompt_snapshot');
        });

        Schema::create('flagged_conversations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('conversation_id')->index();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('persona_id')->nullable();
            $table->uuid('highlighted_message_id')->nullable();
            $table->string('flag_reason')->index();
            $table->string('severity')->default('low')->index();
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->foreignId('assigned_moderator_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('status')->default('pending')->index();
            $table->boolean('priority')->default(false)->index();
            $table->timestamp('flagged_at')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
            $table->foreign('persona_id')->references('id')->on('personas')->nullOnDelete();
            $table->foreign('highlighted_message_id')->references('id')->on('conversation_messages')->nullOnDelete();
        });

        Schema::create('api_usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('persona_id')->nullable();
            $table->uuid('conversation_id')->nullable();
            $table->string('service')->index();
            $table->string('operation')->index();
            $table->unsignedBigInteger('input_tokens')->nullable();
            $table->unsignedBigInteger('output_tokens')->nullable();
            $table->unsignedBigInteger('characters_synthesized')->nullable();
            $table->unsignedInteger('audio_seconds')->nullable();
            $table->decimal('estimated_cost_usd', 10, 6)->default(0);
            $table->unsignedInteger('api_response_time_ms')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->foreign('persona_id')->references('id')->on('personas')->nullOnDelete();
            $table->foreign('conversation_id')->references('id')->on('conversations')->nullOnDelete();
        });

        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('display_name');
            $table->decimal('monthly_price_usd', 8, 2)->default(0);
            $table->decimal('annual_price_usd', 8, 2)->default(0);
            $table->unsignedInteger('persona_limit')->nullable();
            $table->unsignedInteger('conversation_limit_per_month')->nullable();
            $table->unsignedInteger('audio_sample_limit')->nullable();
            $table->unsignedInteger('max_voice_clone_duration_seconds')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreignId('plan_id')->nullable()->after('user_id')->constrained('plans')->nullOnDelete();
            $table->string('plan_name')->nullable()->after('plan_id');
            $table->string('billing_cycle')->nullable()->after('stripe_price');
            $table->timestamp('current_period_start')->nullable()->after('billing_cycle');
            $table->timestamp('current_period_end')->nullable()->after('current_period_start');
            $table->decimal('amount', 10, 2)->default(0)->after('current_period_end');
            $table->string('currency', 3)->default('usd')->after('amount');
            $table->boolean('auto_renew')->default(true)->after('currency');
        });

        Schema::create('stripe_events', function (Blueprint $table): void {
            $table->id();
            $table->string('stripe_event_id')->unique();
            $table->string('type')->index();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('grief_resources', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('organization_name');
            $table->json('countries')->nullable();
            $table->json('languages')->nullable();
            $table->string('resource_type')->index();
            $table->string('url_or_phone');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('display_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('crisis_keywords', function (Blueprint $table): void {
            $table->id();
            $table->string('keyword')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('platform_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('type')->default('support');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('target_audience')->default('all');
            $table->json('target_user_ids')->nullable();
            $table->string('title');
            $table->longText('body');
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('platform_messages');
        Schema::dropIfExists('crisis_keywords');
        Schema::dropIfExists('grief_resources');
        Schema::dropIfExists('stripe_events');

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['plan_name', 'billing_cycle', 'current_period_start', 'current_period_end', 'amount', 'currency', 'auto_renew']);
        });

        Schema::dropIfExists('plans');
        Schema::dropIfExists('api_usage_logs');
        Schema::dropIfExists('flagged_conversations');

        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->dropColumn(['flagged', 'system_prompt_snapshot', 'moderation_metadata']);
        });

        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropColumn([
                'flagged',
                'flag_reason',
                'flag_severity',
                'moderation_confidence',
                'review_status',
                'flagged_at',
                'last_message_preview',
                'confidence_score_average',
                'crisis_detected_at',
                'crisis_trigger_excerpt',
                'crisis_false_positive_at',
            ]);
        });

        Schema::table('audio_samples', function (Blueprint $table): void {
            $table->dropColumn(['format', 'file_size_bytes', 'low_confidence_segments']);
        });

        Schema::table('consent_verifications', function (Blueprint $table): void {
            $table->dropColumn('consent_document_version_hash');
        });

        Schema::table('personas', function (Blueprint $table): void {
            $table->dropColumn(['voice_clone_status', 'storage_bytes', 'confidence_score_average', 'last_conversation_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'avatar_path',
                'phone',
                'country',
                'timezone',
                'registration_ip',
                'status',
                'two_factor_enabled',
                'last_login_at',
                'last_login_ip',
                'login_count',
                'last_active_at',
                'free_access',
                'free_access_expires_at',
            ]);
        });

        Schema::dropIfExists('admin_invitations');
        Schema::dropIfExists('admin_users');
    }
};

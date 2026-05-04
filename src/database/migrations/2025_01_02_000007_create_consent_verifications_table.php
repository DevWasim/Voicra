<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('persona_id');
            $table->string('deceased_first_name');
            $table->boolean('next_of_kin_confirmed')->default(false);
            $table->boolean('ai_understanding_confirmed')->default(false);
            $table->boolean('accuracy_disclaimer_confirmed')->default(false);
            $table->boolean('ethics_policy_confirmed')->default(false);
            $table->string('ip_address');
            $table->text('user_agent');
            $table->timestamp('verified_at');
            $table->timestamps();

            $table->foreign('persona_id')->references('id')->on('personas')->cascadeOnDelete();
            $table->index(['user_id', 'persona_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_verifications');
    }
};

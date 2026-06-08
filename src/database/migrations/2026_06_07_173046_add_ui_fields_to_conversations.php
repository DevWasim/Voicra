<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable();
        });

        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->boolean('is_read')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });

        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->dropColumn('is_read');
        });
    }
};

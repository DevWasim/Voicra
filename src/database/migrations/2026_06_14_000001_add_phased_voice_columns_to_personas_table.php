<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            // Phased voice lifecycle, distinct from the existing build `status` column.
            //   cloning      -> Part 1 IVC in progress
            //   ready_basic  -> voice usable for chat, enhancement may follow
            //   enhancing    -> background full-sample enhancement running
            //   ready        -> fully enhanced
            //   failed       -> clone failed
            if (! Schema::hasColumn('personas', 'voice_status')) {
                $table->string('voice_status')->nullable()->after('eleven_voice_id');
            }

            if (! Schema::hasColumn('personas', 'clone_progress')) {
                $table->unsignedTinyInteger('clone_progress')->default(0)->after('voice_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            if (Schema::hasColumn('personas', 'clone_progress')) {
                $table->dropColumn('clone_progress');
            }
            if (Schema::hasColumn('personas', 'voice_status')) {
                $table->dropColumn('voice_status');
            }
        });
    }
};

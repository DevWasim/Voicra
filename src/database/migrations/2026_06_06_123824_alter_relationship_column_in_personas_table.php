<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE personas DROP CONSTRAINT IF EXISTS personas_relationship_check');
        
        Schema::table('personas', function (Blueprint $table) {
            $table->string('relationship')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_relationship_check CHECK (relationship::text = ANY (ARRAY['child'::character varying, 'parent'::character varying, 'sibling'::character varying, 'spouse'::character varying, 'friend'::character varying, 'grandparent'::character varying]::text[]))");
    }
};

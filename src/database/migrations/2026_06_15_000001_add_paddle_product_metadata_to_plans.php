<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the remaining Paddle metadata columns the Plan model, admin panel,
     * and webhook tests expect: paddle_product_id and the has_monthly /
     * has_yearly availability flags. These complete the plans schema so a
     * plan can be fully described (and purchased) once real Paddle IDs are
     * pasted in from the admin panel.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (!Schema::hasColumn('plans', 'paddle_product_id')) {
                $table->string('paddle_product_id')->nullable()->after('annual_price');
            }
            if (!Schema::hasColumn('plans', 'has_monthly')) {
                $table->boolean('has_monthly')->default(true)->after('paddle_price_id_yearly');
            }
            if (!Schema::hasColumn('plans', 'has_yearly')) {
                $table->boolean('has_yearly')->default(true)->after('has_monthly');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['paddle_product_id', 'has_monthly', 'has_yearly'] as $column) {
                if (Schema::hasColumn('plans', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

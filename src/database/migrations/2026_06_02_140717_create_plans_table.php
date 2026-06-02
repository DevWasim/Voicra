<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        \Illuminate\Support\Facades\DB::statement('DROP TABLE IF EXISTS plans CASCADE');
        
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->decimal('monthly_price', 8, 2)->default(0);
            $table->decimal('annual_price', 8, 2)->nullable();
            $table->string('payment_link_monthly')->nullable();
            $table->string('payment_link_annual')->nullable();
            $table->string('cta_label')->default('Get started');
            $table->string('cta_sublabel')->nullable();
            $table->text('testimonial_text')->nullable();
            $table->string('testimonial_avatar')->nullable();
            $table->string('badge_text')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};

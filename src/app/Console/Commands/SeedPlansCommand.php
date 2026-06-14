<?php

namespace App\Console\Commands;

use Database\Seeders\PlanSeeder;
use Illuminate\Console\Command;

/**
 * Idempotently (re)seed the default subscription plans + features.
 * Safe to run any time: voicra:seed-plans
 */
class SeedPlansCommand extends Command
{
    protected $signature = 'voicra:seed-plans';

    protected $description = 'Create or update the default Voicra subscription plans and their features.';

    public function handle(): int
    {
        $count = PlanSeeder::provision();

        $this->info("Provisioned {$count} plan(s): " . \App\Models\Plan::orderBy('sort_order')->pluck('slug')->implode(', '));

        return self::SUCCESS;
    }
}

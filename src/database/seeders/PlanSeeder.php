<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'free',
                'name' => 'Free',
                'monthly_price' => 0.00,
                'annual_price' => 0.00,
                'is_active' => true,
            ],
            [
                'slug' => 'remembrance',
                'name' => 'Remembrance',
                'monthly_price' => 9.99,
                'annual_price' => 95.88,
                'is_active' => true,
            ],
            [
                'slug' => 'eternal',
                'name' => 'Eternal',
                'monthly_price' => 24.99,
                'annual_price' => 239.88,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $planData) {
            $existing = Plan::where('slug', $planData['slug'])->first();
            
            if ($existing) {
                $existing->update($planData);
                $this->command->info("Updated plan: {$planData['slug']}");
            } else {
                Plan::create($planData);
                $this->command->info("Created plan: {$planData['slug']}");
            }
        }
    }
}
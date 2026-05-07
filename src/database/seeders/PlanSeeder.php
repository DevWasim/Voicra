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
                'display_name' => 'Free',
                'monthly_price_usd' => 0.00,
                'annual_price_usd' => 0.00,
                'persona_limit' => 1,
                'conversation_limit_per_month' => 30,
                'audio_sample_limit' => 1,
                'max_voice_clone_duration_seconds' => 0,
                'features' => [
                    '1 memorial persona',
                    '30 conversations/month',
                    '1 audio sample',
                    'Text-only responses',
                    'Community support',
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'remembrance',
                'display_name' => 'Remembrance',
                'monthly_price_usd' => 9.99,
                'annual_price_usd' => 95.88,
                'persona_limit' => 3,
                'conversation_limit_per_month' => null,
                'audio_sample_limit' => 10,
                'max_voice_clone_duration_seconds' => 3600,
                'features' => [
                    '3 memorial personas',
                    'Unlimited conversations',
                    '10 audio samples per persona',
                    'Voice responses (AI voice)',
                    '1-hour voice cloning',
                    'Email support',
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'eternal',
                'display_name' => 'Eternal',
                'monthly_price_usd' => 24.99,
                'annual_price_usd' => 239.88,
                'persona_limit' => null,
                'conversation_limit_per_month' => null,
                'audio_sample_limit' => null,
                'max_voice_clone_duration_seconds' => null,
                'features' => [
                    'Unlimited memorial personas',
                    'Unlimited conversations',
                    'Unlimited audio samples',
                    'Premium voice synthesis',
                    'Unlimited voice cloning',
                    'PDF Memory Book',
                    'Family sharing (up to 5 members)',
                    'Priority synthesis (faster generation)',
                    '24/7 priority support',
                ],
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
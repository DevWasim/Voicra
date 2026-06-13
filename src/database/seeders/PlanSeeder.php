<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'free',
                'name' => 'Free',
                'tagline' => 'Begin here. Take your time.',
                'description' => 'Start preserving memories at your own pace. No credit card required.',
                'monthly_price' => 0.00,
                'annual_price' => 0.00,
                'cta_label' => 'Begin for free',
                'cta_sublabel' => 'No credit card required',
                'badge_text' => null,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 1,
                'max_personas' => 1,
                'max_voice_minutes' => 10,
                'trial_days' => 0,
                'features' => [
                    ['label' => '1 memorial persona', 'feature_key' => 'max_personas', 'feature_value' => '1', 'is_highlighted' => true, 'sort_order' => 1],
                    ['label' => '10 voice minutes per month', 'feature_key' => 'max_voice_minutes', 'feature_value' => '10', 'is_highlighted' => false, 'sort_order' => 2],
                    ['label' => 'Text conversations', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 3],
                    ['label' => 'Basic memory uploads', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 4],
                    ['label' => 'Community support', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 5],
                ],
            ],
            [
                'slug' => 'remembrance',
                'name' => 'Remembrance',
                'tagline' => 'Hear them again. Feel them close.',
                'description' => 'Full voice cloning and unlimited personas for those who want to truly reconnect.',
                'monthly_price' => 9.99,
                'annual_price' => 95.88,
                'cta_label' => 'Hear them again',
                'cta_sublabel' => 'Cancel anytime. Keep every memory.',
                'badge_text' => 'Most Chosen',
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 2,
                'max_personas' => null,
                'max_voice_minutes' => 60,
                'trial_days' => 7,
                'features' => [
                    ['label' => 'Unlimited memorial personas', 'feature_key' => 'max_personas', 'feature_value' => 'unlimited', 'is_highlighted' => true, 'sort_order' => 1],
                    ['label' => '60 voice minutes per month', 'feature_key' => 'max_voice_minutes', 'feature_value' => '60', 'is_highlighted' => true, 'sort_order' => 2],
                    ['label' => 'HD voice cloning', 'feature_key' => 'hd_voice_enabled', 'feature_value' => 'true', 'is_highlighted' => true, 'sort_order' => 3],
                    ['label' => 'WhatsApp & Messenger import', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 4],
                    ['label' => 'Priority email support', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 5],
                    ['label' => 'Family sharing — 2 members', 'feature_key' => 'family_sharing_limit', 'feature_value' => '2', 'is_highlighted' => false, 'sort_order' => 6],
                    ['label' => 'Voice & text conversations', 'feature_key' => 'voice_enabled', 'feature_value' => 'true', 'is_highlighted' => false, 'sort_order' => 7],
                ],
            ],
            [
                'slug' => 'eternal',
                'name' => 'Eternal',
                'tagline' => 'For the whole family, forever.',
                'description' => 'The complete memorial experience. Unlimited everything, for generations.',
                'monthly_price' => 24.99,
                'annual_price' => 239.88,
                'cta_label' => 'Preserve for generations',
                'cta_sublabel' => 'Everything in Remembrance, plus more.',
                'badge_text' => null,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 3,
                'max_personas' => null,
                'max_voice_minutes' => null,
                'trial_days' => 7,
                'features' => [
                    ['label' => 'Unlimited memorial personas', 'feature_key' => 'max_personas', 'feature_value' => 'unlimited', 'is_highlighted' => true, 'sort_order' => 1],
                    ['label' => 'Unlimited voice minutes', 'feature_key' => 'max_voice_minutes', 'feature_value' => 'unlimited', 'is_highlighted' => true, 'sort_order' => 2],
                    ['label' => 'Premium HD voice cloning', 'feature_key' => 'hd_voice_enabled', 'feature_value' => 'true', 'is_highlighted' => true, 'sort_order' => 3],
                    ['label' => 'Full family sharing — unlimited members', 'feature_key' => 'family_sharing_limit', 'feature_value' => 'unlimited', 'is_highlighted' => true, 'sort_order' => 4],
                    ['label' => 'Dedicated priority support', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 5],
                    ['label' => 'Offline memory export', 'feature_key' => 'offline_export_enabled', 'feature_value' => 'true', 'is_highlighted' => false, 'sort_order' => 6],
                    ['label' => 'Advanced memory analytics', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 7],
                    ['label' => 'WhatsApp, Messenger & email import', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 8],
                    ['label' => 'API access for developers', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 9],
                ],
            ],
        ];

        foreach ($plans as $planData) {
            $features = $planData['features'];
            unset($planData['features']);

            $existing = Plan::where('slug', $planData['slug'])->first();

            if ($existing) {
                $existing->update($planData);
                $plan = $existing;
                $this->command->info("Updated plan: {$planData['slug']}");
            } else {
                $plan = Plan::create($planData);
                $this->command->info("Created plan: {$planData['slug']}");
            }

            // Sync features: delete old and recreate
            $plan->features()->delete();
            foreach ($features as $featureData) {
                $plan->features()->create(array_merge($featureData, ['is_active' => true]));
            }
            $this->command->info("  → Synced " . count($features) . " features for {$planData['slug']}");
        }
    }
}
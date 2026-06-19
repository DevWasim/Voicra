<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $created = self::provision();

        if (isset($this->command)) {
            $this->command->info("Provisioned {$created} plan(s).");
        }
    }

    /**
     * Idempotently create/update the default plans and their features.
     * Console-free so it can be called from a controller, command, or seeder.
     *
     * @return int Number of plans provisioned.
     */
    public static function provision(): int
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
                'has_monthly' => true,
                'has_yearly' => true,
                'max_personas' => 1,
                'max_voice_minutes' => 0,
                'has_memory_feature' => false,
                'trial_days' => 0,
                'features' => [
                    ['label' => '1 memorial persona', 'feature_key' => 'max_personas', 'feature_value' => '1', 'is_highlighted' => true, 'sort_order' => 1],
                    ['label' => '30 conversations per month', 'feature_key' => 'max_conversations_per_month', 'feature_value' => '30', 'is_highlighted' => true, 'sort_order' => 2],
                    ['label' => 'Text conversations only', 'feature_key' => 'voice_enabled', 'feature_value' => 'false', 'is_highlighted' => false, 'sort_order' => 3],
                    ['label' => 'No voice cloning', 'feature_key' => 'voice_cloning_enabled', 'feature_value' => 'false', 'is_highlighted' => false, 'sort_order' => 4],
                    ['label' => 'Basic memory uploads', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 5],
                    ['label' => 'Community support', 'feature_key' => null, 'feature_value' => null, 'is_highlighted' => false, 'sort_order' => 6],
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
                'has_monthly' => true,
                'has_yearly' => true,
                'max_personas' => 3,
                'max_voice_minutes' => 60,
                'has_memory_feature' => true,
                'trial_days' => 7,
                'features' => [
                    ['label' => '3 memorial personas', 'feature_key' => 'max_personas', 'feature_value' => '3', 'is_highlighted' => true, 'sort_order' => 1],
                    ['label' => '500 conversations per month', 'feature_key' => 'max_conversations_per_month', 'feature_value' => '500', 'is_highlighted' => true, 'sort_order' => 2],
                    ['label' => '60 voice minutes per month', 'feature_key' => 'max_voice_minutes', 'feature_value' => '60', 'is_highlighted' => true, 'sort_order' => 3],
                    ['label' => 'HD voice cloning', 'feature_key' => 'voice_cloning_enabled', 'feature_value' => 'true', 'is_highlighted' => true, 'sort_order' => 8],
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
                'has_monthly' => true,
                'has_yearly' => true,
                'max_personas' => null,
                'max_voice_minutes' => null,
                'has_memory_feature' => true,
                'trial_days' => 7,
                'features' => [
                    ['label' => 'Unlimited memorial personas', 'feature_key' => 'max_personas', 'feature_value' => 'unlimited', 'is_highlighted' => true, 'sort_order' => 1],
                    ['label' => 'Unlimited conversations', 'feature_key' => 'max_conversations_per_month', 'feature_value' => 'unlimited', 'is_highlighted' => true, 'sort_order' => 2],
                    ['label' => 'Unlimited voice minutes', 'feature_key' => 'max_voice_minutes', 'feature_value' => 'unlimited', 'is_highlighted' => true, 'sort_order' => 3],
                    ['label' => 'Premium HD voice cloning', 'feature_key' => 'voice_cloning_enabled', 'feature_value' => 'true', 'is_highlighted' => true, 'sort_order' => 10],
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

            $plan = Plan::updateOrCreate(
                ['slug' => $planData['slug']],
                $planData
            );

            // Sync features: delete old and recreate
            $plan->features()->delete();
            foreach ($features as $featureData) {
                $plan->features()->create(array_merge($featureData, ['is_active' => true]));
            }
        }

        return count($plans);
    }
}
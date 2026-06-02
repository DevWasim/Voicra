<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlansSeeder extends Seeder
{
    public function run(): void
    {
        $memory = Plan::create([
            'name' => 'Memory',
            'slug' => 'memory',
            'tagline' => 'For preserving basic memories',
            'monthly_price' => 0.00,
            'annual_price' => 0.00,
            'cta_label' => 'Current Plan',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $memory->features()->createMany([
            ['label' => '1 Persona', 'feature_key' => 'max_personas', 'feature_value' => '1', 'sort_order' => 1],
            ['label' => '10 Conversations / mo', 'feature_key' => 'max_conversations_per_month', 'feature_value' => '10', 'sort_order' => 2],
            ['label' => 'Text replies only', 'feature_key' => 'voice_enabled', 'feature_value' => 'false', 'sort_order' => 3],
            ['label' => '30MB Voice storage', 'feature_key' => 'max_storage_mb', 'feature_value' => '30', 'sort_order' => 4],
            ['label' => 'Community support', 'feature_key' => 'support_level', 'feature_value' => 'community', 'sort_order' => 5],
        ]);

        $voice = Plan::create([
            'name' => 'Voice',
            'slug' => 'voice',
            'tagline' => 'Hear them speak again',
            'monthly_price' => 13.00,
            'annual_price' => 124.80,
            'payment_link_monthly' => 'https://buy.stripe.com/voice-monthly',
            'payment_link_annual' => 'https://buy.stripe.com/voice-annual',
            'cta_label' => 'Upgrade to Voice',
            'badge_text' => 'Most Chosen',
            'is_featured' => true,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $voice->features()->createMany([
            ['label' => '5 Personas', 'feature_key' => 'max_personas', 'feature_value' => '5', 'sort_order' => 1],
            ['label' => 'Unlimited Conversations', 'feature_key' => 'max_conversations_per_month', 'feature_value' => 'unlimited', 'sort_order' => 2],
            ['label' => 'Real voice replies', 'feature_key' => 'voice_enabled', 'feature_value' => 'true', 'is_highlighted' => true, 'highlight_note' => 'their actual voice', 'sort_order' => 3],
            ['label' => '500MB Voice storage', 'feature_key' => 'max_storage_mb', 'feature_value' => '500', 'sort_order' => 4],
            ['label' => 'Priority support', 'feature_key' => 'support_level', 'feature_value' => 'priority', 'sort_order' => 5],
        ]);

        $legacy = Plan::create([
            'name' => 'Legacy',
            'slug' => 'legacy',
            'tagline' => 'For the whole family',
            'monthly_price' => 35.00,
            'annual_price' => 336.00,
            'payment_link_monthly' => 'https://buy.stripe.com/legacy-monthly',
            'payment_link_annual' => 'https://buy.stripe.com/legacy-annual',
            'cta_label' => 'Upgrade to Legacy',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $legacy->features()->createMany([
            ['label' => 'Unlimited Personas', 'feature_key' => 'max_personas', 'feature_value' => 'unlimited', 'sort_order' => 1],
            ['label' => 'Unlimited Conversations', 'feature_key' => 'max_conversations_per_month', 'feature_value' => 'unlimited', 'sort_order' => 2],
            ['label' => 'Real voice replies', 'feature_key' => 'voice_enabled', 'feature_value' => 'true', 'is_highlighted' => true, 'highlight_note' => 'HD quality', 'sort_order' => 3],
            ['label' => '5GB Voice storage', 'feature_key' => 'max_storage_mb', 'feature_value' => '5120', 'sort_order' => 4],
            ['label' => 'Family sharing', 'feature_key' => 'family_sharing_enabled', 'feature_value' => 'true', 'sort_order' => 5],
        ]);
    }
}

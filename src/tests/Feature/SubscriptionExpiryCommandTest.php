<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SubscriptionExpiryCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_ignores_users_within_grace_period()
    {
        Config::set('voicra.paddle.grace_period_days', 3);

        $user = User::factory()->create([
            'subscription_tier' => 'remembrance',
            'subscription_status' => 'past_due',
            'subscription_ends_at' => now()->subDays(1), // Ended 1 day ago (within 3 day grace)
        ]);

        $this->artisan('voicra:enforce-subscription-expiry')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertEquals('remembrance', $user->subscription_tier);
        $this->assertEquals('past_due', $user->subscription_status);
    }

    public function test_downgrades_users_past_grace_period()
    {
        Config::set('voicra.paddle.grace_period_days', 3);

        $plan = Plan::create([
            'slug' => 'remembrance',
            'name' => 'Remembrance',
            'monthly_price' => 9.99,
            'annual_price' => 95.88,
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'subscription_tier' => 'remembrance',
            'subscription_status' => 'canceled',
            'subscription_ends_at' => now()->subDays(4), // Ended 4 days ago (past 3 day grace)
            'current_plan_id' => $plan->id,
        ]);

        $this->artisan('voicra:enforce-subscription-expiry')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertEquals('free', $user->subscription_tier);
        $this->assertEquals('expired', $user->subscription_status);
        $this->assertNull($user->current_plan_id);
    }

    public function test_ignores_active_subscriptions()
    {
        $user = User::factory()->create([
            'subscription_tier' => 'remembrance',
            'subscription_status' => 'active',
            'subscription_ends_at' => now()->subDays(10), // Should be ignored because status is active
        ]);

        $this->artisan('voicra:enforce-subscription-expiry')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertEquals('remembrance', $user->subscription_tier);
    }
}

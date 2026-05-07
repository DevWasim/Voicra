<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlanSeeder::class);
    }

    public function test_user_can_create_checkout_session(): void
    {
        $user = User::factory()->create();

        $plan = Plan::where('slug', 'remembrance')->first();

        Http::fake([
            'api.stripe.com/*' => Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/test',
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/checkout/session', [
            'plan_slug' => 'remembrance',
            'billing_cycle' => 'monthly',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'checkout_url',
                'session_id',
                'expires_at',
            ]);
    }

    public function test_checkout_fails_without_plan(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/checkout/session', [
            'plan_slug' => 'nonexistent_plan',
            'billing_cycle' => 'monthly',
        ]);

        $response->assertStatus(422);
    }

    public function test_unauthenticated_user_cannot_checkout(): void
    {
        $response = $this->postJson('/api/checkout/session', [
            'plan_slug' => 'remembrance',
            'billing_cycle' => 'monthly',
        ]);

        $response->assertStatus(401);
    }

    public function test_user_can_access_billing_portal(): void
    {
        $user = User::factory()->create([
            'stripe_id' => 'cus_test123',
        ]);

        Http::fake([
            'api.stripe.com/*' => Http::response([
                'url' => 'https://billing.stripe.com/test',
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/billing/portal');

        $response->assertStatus(200)
            ->assertJsonStructure(['portal_url']);
    }

    public function test_user_without_subscription_cannot_access_portal(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/billing/portal');

        $response->assertStatus(404);
    }

    public function test_checkout_validates_billing_cycle(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/checkout/session', [
            'plan_slug' => 'remembrance',
            'billing_cycle' => 'weekly',
        ]);

        $response->assertStatus(422);
    }
}
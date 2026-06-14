<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutIntentTest extends TestCase
{
    use RefreshDatabase;

    protected Plan $activePlan;
    protected Plan $inactivePlan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activePlan = Plan::create([
            'slug' => 'remembrance',
            'name' => 'Remembrance',
            'monthly_price' => 9.99,
            'annual_price' => 95.88,
            'paddle_price_id_monthly' => 'pri_123',
            'paddle_price_id_yearly' => 'pri_456',
            'is_active' => true,
        ]);

        $this->inactivePlan = Plan::create([
            'slug' => 'eternal',
            'name' => 'Eternal',
            'monthly_price' => 24.99,
            'annual_price' => 239.88,
            'paddle_price_id_monthly' => 'pri_789',
            'is_active' => false,
        ]);
    }

    public function test_checkout_intent_requires_valid_billing_period(): void
    {
        $response = $this->get('/checkout/intent/remembrance/daily');

        $response->assertRedirect(route('pricing'));
        $response->assertSessionHas('error', 'Please choose a valid billing period.');
    }

    public function test_checkout_intent_requires_active_and_valid_plan(): void
    {
        // Test invalid slug
        $response = $this->get('/checkout/intent/non-existent/monthly');
        $response->assertRedirect(route('pricing'));
        $response->assertSessionHas('error', 'That plan is not available right now.');

        // Test inactive plan
        $response = $this->get('/checkout/intent/eternal/monthly');
        $response->assertRedirect(route('pricing'));
        $response->assertSessionHas('error', 'That plan is not available right now.');
    }

    public function test_checkout_intent_requires_paddle_price_id_for_period(): void
    {
        $noPricePlan = Plan::create([
            'slug' => 'custom',
            'name' => 'Custom Plan',
            'monthly_price' => 50.00,
            'is_active' => true,
        ]);

        $response = $this->get('/checkout/intent/custom/monthly');
        $response->assertRedirect(route('pricing'));
        $response->assertSessionHas('error', 'Custom Plan is not yet available for purchase. Thank you for your patience while we finish setting it up.');
    }

    public function test_checkout_intent_stores_guest_intent_and_redirects_to_register(): void
    {
        $response = $this->get('/checkout/intent/remembrance/monthly');

        $response->assertRedirect(route('register'));
        $this->assertEquals([
            'plan_slug' => 'remembrance',
            'billing_period' => 'monthly',
        ], session('checkout_intent'));

        $this->assertEquals(route('billing.checkout'), session('url.intended'));
    }

    public function test_checkout_intent_redirects_authenticated_user_directly_to_checkout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/checkout/intent/remembrance/annual');

        $response->assertRedirect(route('billing.checkout'));
        $this->assertEquals([
            'plan_slug' => 'remembrance',
            'billing_period' => 'annual',
        ], session('checkout_intent'));
    }

    public function test_checkout_launch_requires_session_intent(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/billing/checkout');
        $response->assertRedirect(route('dashboard'));
    }

    public function test_checkout_launch_renders_paddle_launcher_with_price_id(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession([
                'checkout_intent' => [
                    'plan_slug' => 'remembrance',
                    'billing_period' => 'annual',
                ]
            ])
            ->get('/billing/checkout');

        $response->assertStatus(200);
        $response->assertViewIs('checkout-launch');
        $response->assertViewHasAll([
            'email' => $user->email,
            'priceId' => 'pri_456',
            'period' => 'annual',
        ]);

        // Verify session was cleared
        $this->assertNull(session('checkout_intent'));
    }
}

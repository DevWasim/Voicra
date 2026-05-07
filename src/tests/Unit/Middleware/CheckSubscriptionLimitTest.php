<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\CheckSubscriptionLimit;
use App\Models\Persona;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CheckSubscriptionLimitTest extends TestCase
{
    use RefreshDatabase;

    private CheckSubscriptionLimit $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlanSeeder::class);
        $this->middleware = new CheckSubscriptionLimit();
    }

    private function createRequest(string $uri = '/test', string $method = 'GET'): Request
    {
        $request = Request::create($uri, $method);
        $request->setMethod($method);
        return $request;
    }

    public function test_free_user_is_not_checked(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
        ]);

        $request = $this->createRequest();
        $request->setUserResolver(fn() => $user);

        $response = $this->middleware->handle($request, fn($req) => response()->json(['ok' => true]));

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_premium_user_passes_within_limits(): void
    {
        $plan = Plan::where('slug', 'remembrance')->first();

        $user = User::factory()->create([
            'subscription_tier' => 'remembrance',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'stripe_id' => 'sub_test123',
            'stripe_status' => 'active',
            'type' => 'default',
            'billing_cycle' => 'monthly',
            'current_period_end' => now()->addMonth(),
        ]);

        $request = $this->createRequest();
        $request->setUserResolver(fn() => $user);

        $response = $this->middleware->handle($request, fn($req) => response()->json(['ok' => true]));

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_persona_limit_is_checked(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
        ]);

        Persona::create(['user_id' => $user->id, 'name' => 'Persona 1', 'relationship' => 'parent', 'status' => 'ready']);
        Persona::create(['user_id' => $user->id, 'name' => 'Persona 2', 'relationship' => 'parent', 'status' => 'ready']);

        $request = $this->createRequest('/api/personas', 'POST');
        $request->setUserResolver(fn() => $user);
        $request->attributes->set('resource', 'persona');

        $response = $this->middleware->handle($request, fn($req) => response()->json(['ok' => true]));

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertStringContainsString('persona limit', $response->getContent());
    }

    public function test_free_user_conversation_limit_is_enforced(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
            'conversations_this_month' => 30,
        ]);

        $request = $this->createRequest('/api/conversations', 'POST');
        $request->setUserResolver(fn() => $user);
        $request->attributes->set('resource', 'conversation');

        $response = $this->middleware->handle($request, fn($req) => response()->json(['ok' => true]));

        $this->assertEquals(403, $response->getStatusCode());
    }

    public function test_voice_clone_blocked_on_free_plan(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
        ]);

        $request = $this->createRequest('/api/voice-clone', 'POST');
        $request->setUserResolver(fn() => $user);
        $request->attributes->set('resource', 'voice_clone');

        $response = $this->middleware->handle($request, fn($req) => response()->json(['ok' => true]));

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertStringContainsString('not available', $response->getContent());
    }

    public function test_unauthenticated_request_passes(): void
    {
        $request = $this->createRequest();

        $response = $this->middleware->handle($request, fn($req) => response()->json(['ok' => true]));

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_upgrade_url_returned_on_limit_exceeded(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
            'conversations_this_month' => 30,
        ]);

        $request = $this->createRequest('/api/conversations', 'POST');
        $request->setUserResolver(fn() => $user);
        $request->attributes->set('resource', 'conversation');

        $response = $this->middleware->handle($request, fn($req) => response()->json(['ok' => true]));

        $responseData = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('upgrade_url', $responseData);
    }
}
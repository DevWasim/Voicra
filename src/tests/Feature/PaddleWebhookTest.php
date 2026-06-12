<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Models\PaddleWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PaddleWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('cashier.webhook_secret', 'test_secret');
    }

    private function getSignature(string $payload): string
    {
        $timestamp = time();
        $signedPayload = "{$timestamp}:{$payload}";
        $signature = hash_hmac('sha256', $signedPayload, 'test_secret');
        return "ts={$timestamp};h1={$signature}";
    }

    public function test_rejects_invalid_signature()
    {
        $payload = ['event_id' => 'evt_123', 'event_type' => 'subscription.created'];
        $jsonPayload = json_encode($payload);

        $response = $this->postJson('/paddle/webhook', $payload, [
            'Paddle-Signature' => 'ts=123;h1=invalid',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('paddle_webhook_events', ['paddle_event_id' => 'evt_123']);
    }

    public function test_processes_subscription_created()
    {
        $this->withoutExceptionHandling();
        $user = User::factory()->create();
        $plan = Plan::create([
            'name' => 'Pro',
            'slug' => 'remembrance',
            'paddle_product_id' => 'pro_123',
            'paddle_price_id_monthly' => 'pri_01h',
            'paddle_price_id_yearly' => 'pri_67890',
            'has_monthly' => true,
            'has_yearly' => true,
        ]);

        $payload = [
            'event_id' => 'evt_123',
            'event_type' => 'subscription.created',
            'data' => [
                'id' => 'sub_123',
                'status' => 'active',
                'customer_id' => 'cus_123',
                'items' => [[
                    'status' => 'active',
                    'quantity' => 1,
                    'price' => [
                        'id' => 'pri_01h',
                        'product_id' => 'pro_123',
                    ],
                ]],
                'custom_data' => ['billable_id' => (string) $user->id, 'billable_type' => User::class],
            ]
        ];
        $jsonPayload = json_encode($payload);

        // Create a customer record so Cashier can find the billable model
        $user->customer()->create([
            'paddle_id' => 'cus_123',
            'name' => $user->name,
            'email' => $user->email,
        ]);

        // Removed manual subscription creation so Cashier can handle it

        $response = $this->postJson('/paddle/webhook', $payload, [
            'Paddle-Signature' => $this->getSignature($jsonPayload),
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('paddle_webhook_events', [
            'paddle_event_id' => 'evt_123',
            'event_type' => 'subscription.created',
        ]);

        $user->refresh();
        $this->assertEquals('remembrance', $user->subscription_tier);
        $this->assertEquals('active', $user->subscription_status);
        $this->assertEquals($plan->id, $user->current_plan_id);
    }

    public function test_idempotent_event_processing()
    {
        $this->withoutExceptionHandling();
        PaddleWebhookEvent::recordAndMark('evt_123', 'subscription.created', []);

        $payload = [
            'event_id' => 'evt_123',
            'event_type' => 'subscription.created',
            'data' => [
                'id' => 'sub_123',
                'customer_id' => 'cus_123',
            ],
        ];
        $jsonPayload = json_encode($payload);

        $response = $this->postJson('/paddle/webhook', $payload, [
            'Paddle-Signature' => $this->getSignature($jsonPayload),
        ]);

        $response->assertStatus(200);
        // Ensure no duplicate processing logic runs
    }
}

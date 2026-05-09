<?php

namespace Tests\Unit\Services;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Models\User;
use App\Services\SubscriptionQuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionQuotaServiceTest extends TestCase
{
    use RefreshDatabase;

    private SubscriptionQuotaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SubscriptionQuotaService();
    }

    public function test_free_user_can_start_conversation_within_limit(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
            'conversations_this_month' => 25,
        ]);

        $result = $this->service->canStartConversation($user);

        $this->assertTrue($result['allowed']);
        $this->assertNull($result['reason']);
    }

    public function test_free_user_cannot_start_conversation_at_limit(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
            'conversations_this_month' => 30,
        ]);

        $result = $this->service->canStartConversation($user);

        $this->assertFalse($result['allowed']);
        $this->assertEquals('monthly_limit_exceeded', $result['reason']);
        $this->assertEquals(30, $result['limit']);
        $this->assertEquals(30, $result['current']);
        $this->assertArrayHasKey('upgrade_url', $result);
    }

    public function test_premium_user_can_start_unlimited_conversations(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'remembrance',
            'conversations_this_month' => 9999,
        ]);

        $result = $this->service->canStartConversation($user);

        $this->assertTrue($result['allowed']);
    }

    public function test_free_user_cannot_upload_audio_sample_at_limit(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
        ]);

        AudioSample::create([
            'persona_id' => 1,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
        ]);

        $result = $this->service->canUploadAudioSample($user);

        $this->assertFalse($result['allowed']);
        $this->assertEquals('audio_limit_exceeded', $result['reason']);
        $this->assertEquals(1, $result['limit']);
    }

    public function test_eternal_user_has_unlimited_audio_samples(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'eternal',
        ]);

        for ($i = 0; $i < 20; $i++) {
            AudioSample::create([
                'persona_id' => $i + 1,
                'storage_path' => "test/sample{$i}.mp3",
                'status' => 'transcribed',
            ]);
        }

        $result = $this->service->canUploadAudioSample($user);

        $this->assertTrue($result['allowed']);
    }

    public function test_free_user_cannot_create_persona_at_limit(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
        ]);

        Persona::create(['user_id' => $user->id, 'name' => 'Persona 1', 'relationship' => 'parent', 'status' => 'ready']);

        $result = $this->service->canCreatePersona($user);

        $this->assertFalse($result['allowed']);
        $this->assertEquals('persona_limit_exceeded', $result['reason']);
    }

    public function test_remembrance_user_can_create_up_to_3_personas(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'remembrance',
        ]);

        for ($i = 0; $i < 3; $i++) {
            Persona::create([
                'user_id' => $user->id,
                'name' => "Persona {$i}",
                'relationship' => 'parent',
                'status' => 'ready',
            ]);
        }

        $result = $this->service->canCreatePersona($user);

        $this->assertFalse($result['allowed']);
        $this->assertEquals(3, $result['limit']);
    }

    public function test_voice_responses_allowed_for_premium_tiers(): void
    {
        $remembranceUser = User::factory()->create(['subscription_tier' => 'remembrance']);
        $eternalUser = User::factory()->create(['subscription_tier' => 'eternal']);

        $this->assertTrue($this->service->canUseVoiceResponses($remembranceUser));
        $this->assertTrue($this->service->canUseVoiceResponses($eternalUser));
    }

    public function test_voice_responses_blocked_for_free_tier(): void
    {
        $user = User::factory()->create(['subscription_tier' => 'free']);

        $this->assertFalse($this->service->canUseVoiceResponses($user));
    }

    public function test_get_remaining_conversations_for_free_tier(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
            'conversations_this_month' => 15,
        ]);

        $remaining = $this->service->getRemainingConversations($user);

        $this->assertEquals(15, $remaining);
    }

    public function test_get_remaining_conversations_returns_null_for_premium(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'remembrance',
        ]);

        $remaining = $this->service->getRemainingConversations($user);

        $this->assertNull($remaining);
    }

    public function test_reset_monthly_counters(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
            'conversations_this_month' => 25,
        ]);

        $this->service->resetMonthlyCounters($user);

        $user->refresh();
        $this->assertEquals(0, $user->conversations_this_month);
    }

    public function test_free_user_at_exactly_limit(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'free',
            'conversations_this_month' => 30,
        ]);

        $result = $this->service->canStartConversation($user);

        $this->assertFalse($result['allowed']);
        $this->assertEquals(0, $result['limit'] - $result['current']);
    }

    public function test_remembrance_user_can_upload_up_to_10_audio_samples(): void
    {
        $user = User::factory()->create(['subscription_tier' => 'remembrance']);

        for ($i = 0; $i < 10; $i++) {
            AudioSample::create([
                'persona_id' => $i + 1,
                'storage_path' => "test/sample{$i}.mp3",
                'status' => 'transcribed',
            ]);
        }

        $result = $this->service->canUploadAudioSample($user);

        $this->assertFalse($result['allowed']);
        $this->assertEquals(10, $result['limit']);
    }
}
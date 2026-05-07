<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\SessionGuardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionGuardServiceTest extends TestCase
{
    use RefreshDatabase;

    private SessionGuardService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SessionGuardService();
    }

    public function test_no_break_when_under_limit(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $this->assertFalse($result['should_break']);
        $this->assertNull($result['type']);
        $this->assertNull($result['message']);
    }

    public function test_break_when_over_session_limit(): void
    {
        config(['voicra.session.max_minutes' => 90]);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 95,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $this->assertTrue($result['should_break']);
        $this->assertEquals('session_limit', $result['type']);
        $this->assertStringContainsString('90 minutes', $result['message']);
    }

    public function test_grief_nudge_at_interval(): void
    {
        config(['voicra.session.grief_nudge_interval' => 10]);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 10,
        ]);

        $result = $this->service->check($user);

        $this->assertFalse($result['should_break']);
        $this->assertEquals('grief_nudge', $result['type']);
        $this->assertStringContainsString('grief resources', $result['message']);
    }

    public function test_no_grief_nudge_before_interval(): void
    {
        config(['voicra.session.grief_nudge_interval' => 10]);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $this->assertFalse($result['should_break']);
        $this->assertNull($result['type']);
    }

    public function test_no_grief_nudge_at_zero_sessions(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 0,
        ]);

        $result = $this->service->check($user);

        $this->assertFalse($result['should_break']);
        $this->assertNull($result['type']);
    }

    public function test_session_reset_at_yesterday(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 80,
            'last_session_reset_at' => now()->subDay(),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $this->assertFalse($result['should_break']);
        
        $user->refresh();
        $this->assertEquals(0, $user->session_minutes_today);
    }

    public function test_session_reset_at_past_date(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 80,
            'last_session_reset_at' => now()->subDays(5),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $user->refresh();
        $this->assertEquals(0, $user->session_minutes_today);
    }

    public function test_record_minutes_increments_count(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
            'last_session_reset_at' => now(),
        ]);

        $this->service->recordMinutes($user, 15);

        $user->refresh();
        $this->assertEquals(45, $user->session_minutes_today);
    }

    public function test_get_grief_resources_returns_array(): void
    {
        $resources = $this->service->getGriefResources();

        $this->assertIsArray($resources);
        $this->assertCount(5, $resources);
        $this->assertArrayHasKey('name', $resources[0]);
        $this->assertArrayHasKey('url', $resources[0]);
    }

    public function test_grief_resources_include_crisis_contacts(): void
    {
        $resources = $this->service->getGriefResources();

        $hasCrisisLine = collect($resources)->contains(function ($resource) {
            return str_contains($resource['url'], 'crisis') 
                || str_contains($resource['url'], '988');
        });

        $this->assertTrue($hasCrisisLine);
    }

    public function test_session_limit_uses_config_value(): void
    {
        config(['voicra.session.max_minutes' => 60]);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 65,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $this->assertTrue($result['should_break']);
        $this->assertStringContainsString('60 minutes', $result['message']);
    }

    public function test_grief_nudge_uses_config_interval(): void
    {
        config(['voicra.session.grief_nudge_interval' => 5]);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $this->assertFalse($result['should_break']);
    }

    public function test_grief_nudge_at_5_sessions_with_interval_5(): void
    {
        config(['voicra.session.grief_nudge_interval' => 5]);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
            'last_session_reset_at' => now(),
            'conversations_this_month' => 5,
        ]);

        $result = $this->service->check($user);

        $this->assertEquals('grief_nudge', $result['type']);
    }
}
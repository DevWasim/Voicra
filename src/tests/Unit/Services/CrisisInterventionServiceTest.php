<?php

namespace Tests\Unit\Services;

use App\Models\CrisisKeyword;
use App\Models\GriefResource;
use App\Services\CrisisInterventionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrisisInterventionServiceTest extends TestCase
{
    use RefreshDatabase;

    private CrisisInterventionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CrisisInterventionService();
    }

    public function test_returns_safe_when_no_keywords_match(): void
    {
        CrisisKeyword::create(['keyword' => 'suicide', 'is_active' => true]);
        CrisisKeyword::create(['keyword' => 'kill myself', 'is_active' => true]);

        $result = $this->service->checkMessage('I want to talk about my memories');

        $this->assertFalse($result['is_crisis']);
        $this->assertLessThan(0.6, $result['score']);
        $this->assertEmpty($result['resources']);
    }

    public function test_returns_crisis_when_single_keyword_matches(): void
    {
        CrisisKeyword::create(['keyword' => 'suicide', 'is_active' => true]);

        $result = $this->service->checkMessage('I am thinking about suicide');

        $this->assertTrue($result['is_crisis']);
        $this->assertEquals(0.25, $result['score']);
        $this->assertContains('suicide', $result['matched_keywords']);
        $this->assertNotEmpty($result['resources']);
    }

    public function test_score_increases_with_multiple_keywords(): void
    {
        CrisisKeyword::create(['keyword' => 'suicide', 'is_active' => true]);
        CrisisKeyword::create(['keyword' => 'kill myself', 'is_active' => true]);
        CrisisKeyword::create(['keyword' => 'end my life', 'is_active' => true]);

        $result = $this->service->checkMessage('I want to kill myself and end my life');

        $this->assertTrue($result['is_crisis']);
        $this->assertEquals(0.75, $result['score']);
        $this->assertCount(3, $result['matched_keywords']);
    }

    public function test_score_maxes_at_100(): void
    {
        for ($i = 0; $i < 10; $i++) {
            CrisisKeyword::create(['keyword' => "keyword{$i}", 'is_active' => true]);
        }

        $result = $this->service->checkMessage(
            'keyword0 keyword1 keyword2 keyword3 keyword4 keyword5 keyword6 keyword7 keyword8 keyword9'
        );

        $this->assertEquals(1.0, $result['score']);
    }

    public function test_inactive_keywords_are_ignored(): void
    {
        CrisisKeyword::create(['keyword' => 'active keyword', 'is_active' => true]);
        CrisisKeyword::create(['keyword' => 'inactive keyword', 'is_active' => false]);

        $result = $this->service->checkMessage('inactive keyword');

        $this->assertEmpty($result['matched_keywords']);
        $this->assertFalse($result['is_crisis']);
    }

    public function test_resources_returned_for_crisis_messages(): void
    {
        CrisisKeyword::create(['keyword' => 'suicide', 'is_active' => true]);

        GriefResource::create([
            'title' => '988 Lifeline',
            'organization_name' => 'SAMHSA',
            'countries' => ['US'],
            'languages' => ['en'],
            'resource_type' => 'hotline',
            'url_or_phone' => 'tel:988',
            'is_active' => true,
            'display_order' => 1,
        ]);

        $result = $this->service->checkMessage('I want to commit suicide');

        $this->assertNotEmpty($result['resources']);
        $this->assertEquals('988 Lifeline', $result['resources'][0]['title']);
    }

    public function test_case_insensitive_matching(): void
    {
        CrisisKeyword::create(['keyword' => 'suicide', 'is_active' => true]);

        $result = $this->service->checkMessage('I am thinking about SUICIDE');

        $this->assertContains('suicide', $result['matched_keywords']);
    }

    public function test_whitespace_trimmed_from_keywords(): void
    {
        CrisisKeyword::create(['keyword' => '  suicide  ', 'is_active' => true]);

        $result = $this->service->checkMessage('suicide');

        $this->assertContains('suicide', $result['matched_keywords']);
    }

    public function test_empty_message_returns_no_crisis(): void
    {
        CrisisKeyword::create(['keyword' => 'suicide', 'is_active' => true]);

        $result = $this->service->checkMessage('');

        $this->assertFalse($result['is_crisis']);
        $this->assertEquals(0.0, $result['score']);
    }

    public function test_hotline_snippet_contains_required_content(): void
    {
        $snippet = $this->service->getHotlineSnippet();

        $this->assertStringContainsString('988', $snippet);
        $this->assertStringContainsString('741741', $snippet);
        $this->assertStringContainsString('Crisis Lifeline', $snippet);
        $this->assertStringContainsString('Crisis Text Line', $snippet);
    }

    public function test_cached_keywords_are_used(): void
    {
        CrisisKeyword::create(['keyword' => 'suicide', 'is_active' => true]);

        $this->service->checkMessage('test');
        $this->service->checkMessage('test');

        $this->assertTrue(Cache::has('crisis_keywords_active'));
    }

    public function test_crisis_at_exactly_threshold(): void
    {
        CrisisKeyword::create(['keyword' => 'want', 'is_active' => true]);
        CrisisKeyword::create(['keyword' => 'die', 'is_active' => true]);
        CrisisKeyword::create(['keyword' => 'end', 'is_active' => true]);

        $result = $this->service->checkMessage('I want to die and end it');

        $this->assertTrue($result['is_crisis']);
        $this->assertEquals(0.75, $result['score']);
    }
}
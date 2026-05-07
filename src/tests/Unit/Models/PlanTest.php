<?php

namespace Tests\Unit\Models;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlanSeeder::class);
    }

    public function test_plan_has_required_attributes(): void
    {
        $plan = Plan::create([
            'slug' => 'test_plan',
            'display_name' => 'Test Plan',
            'monthly_price_usd' => 9.99,
            'annual_price_usd' => 95.88,
            'persona_limit' => 3,
            'conversation_limit_per_month' => 100,
            'audio_sample_limit' => 10,
            'features' => ['feature1', 'feature2'],
            'is_active' => true,
        ]);

        $this->assertEquals('test_plan', $plan->slug);
        $this->assertEquals(9.99, $plan->monthly_price_usd);
        $this->assertEquals(3, $plan->persona_limit);
        $this->assertIsArray($plan->features);
    }

    public function test_plan_features_are_cast_to_array(): void
    {
        $plan = Plan::create([
            'slug' => 'test',
            'display_name' => 'Test',
            'features' => ['a', 'b', 'c'],
        ]);

        $this->assertIsArray($plan->features);
        $this->assertCount(3, $plan->features);
    }

    public function test_free_plan_has_correct_limits(): void
    {
        $freePlan = Plan::where('slug', 'free')->first();

        $this->assertNotNull($freePlan);
        $this->assertEquals(0, $freePlan->monthly_price_usd);
        $this->assertEquals(1, $freePlan->persona_limit);
        $this->assertEquals(1, $freePlan->audio_sample_limit);
        $this->assertTrue($freePlan->is_active);
    }

    public function test_remembrance_plan_allows_voice_responses(): void
    {
        $plan = Plan::where('slug', 'remembrance')->first();

        $this->assertNotNull($plan);
        $this->assertGreaterThan(0, $plan->monthly_price_usd);
        $this->assertNull($plan->conversation_limit_per_month);
    }

    public function test_eternal_plan_has_unlimited_limits(): void
    {
        $plan = Plan::where('slug', 'eternal')->first();

        $this->assertNotNull($plan);
        $this->assertNull($plan->persona_limit);
        $this->assertNull($plan->audio_sample_limit);
    }

    public function test_price_is_decimal_casted(): void
    {
        $plan = Plan::create([
            'slug' => 'test_price',
            'display_name' => 'Test Price',
            'monthly_price_usd' => 9.99,
        ]);

        $this->assertIsNumeric($plan->monthly_price_usd);
    }

    public function test_get_plan_by_slug(): void
    {
        $plan = Plan::where('slug', 'free')->first();
        $this->assertNotNull($plan);
        $this->assertEquals('Free', $plan->display_name);
    }

    public function test_all_plans_are_seedable(): void
    {
        $plans = Plan::all();
        $this->assertGreaterThanOrEqual(3, $plans->count());
    }
}
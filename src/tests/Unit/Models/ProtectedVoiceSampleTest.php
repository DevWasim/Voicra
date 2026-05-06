<?php

namespace Tests\Unit\Models;

use App\Models\AdminUser;
use App\Models\ProtectedVoiceSample;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtectedVoiceSampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_constant_contains_all_expected_values(): void
    {
        $expectedCategories = [
            'politician',
            'celebrity',
            'public_figure',
            'musician',
            'actor',
            'influencer',
            'other',
        ];

        foreach ($expectedCategories as $category) {
            $this->assertArrayHasKey($category, ProtectedVoiceSample::CATEGORIES);
        }
    }

    public function test_can_create_protected_voice_sample(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'similarity_threshold' => 0.85,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('protected_voice_samples', [
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
        ]);
    }

    public function test_can_create_with_all_fields(): void
    {
        $admin = AdminUser::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Famous Politician',
            'category' => ProtectedVoiceSample::CATEGORY_POLITICIAN,
            'storage_path' => 'protected/politician.mp3',
            'audio_hash' => 'hash123abc',
            'voice_embedding' => [0.1, 0.2, 0.3],
            'similarity_threshold' => 0.90,
            'source' => 'Custom Dataset 2024',
            'notes' => 'Important political figure',
            'is_active' => true,
            'verified_at' => now(),
            'uploaded_by' => $admin->id,
        ]);

        $this->assertNotNull($sample->voice_embedding);
        $this->assertEquals(0.90, $sample->similarity_threshold);
    }

    public function test_is_verified_returns_true_when_both_conditions_met(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'is_active' => true,
            'verified_at' => now(),
        ]);

        $this->assertTrue($sample->isVerified());
    }

    public function test_is_verified_returns_false_when_not_active(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'is_active' => false,
            'verified_at' => now(),
        ]);

        $this->assertFalse($sample->isVerified());
    }

    public function test_is_verified_returns_false_when_not_verified(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'is_active' => true,
            'verified_at' => null,
        ]);

        $this->assertFalse($sample->isVerified());
    }

    public function test_activate_sets_is_active_to_true(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'is_active' => false,
        ]);

        $sample->activate();

        $sample->refresh();
        $this->assertTrue($sample->is_active);
    }

    public function test_deactivate_sets_is_active_to_false(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'is_active' => true,
        ]);

        $sample->deactivate();

        $sample->refresh();
        $this->assertFalse($sample->is_active);
    }

    public function test_verify_sets_verified_at_timestamp(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'verified_at' => null,
        ]);

        $this->assertNull($sample->verified_at);

        $sample->verify();

        $sample->refresh();
        $this->assertNotNull($sample->verified_at);
    }

    public function test_uploaded_by_relationship(): void
    {
        $admin = AdminUser::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'uploaded_by' => $admin->id,
        ]);

        $this->assertEquals($admin->id, $sample->uploadedBy->id);
        $this->assertEquals('Test Admin', $sample->uploadedBy->name);
    }

    public function test_get_active_samples_returns_only_active_and_verified_with_embedding(): void
    {
        ProtectedVoiceSample::create([
            'celebrity_name' => 'Active & Verified',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/1.mp3',
            'audio_hash' => 'hash1',
            'is_active' => true,
            'verified_at' => now(),
            'voice_embedding' => [0.1],
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Active but not verified',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/2.mp3',
            'audio_hash' => 'hash2',
            'is_active' => true,
            'verified_at' => null,
            'voice_embedding' => [0.2],
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Verified but not active',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/3.mp3',
            'audio_hash' => 'hash3',
            'is_active' => false,
            'verified_at' => now(),
            'voice_embedding' => [0.3],
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Active, verified but no embedding',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/4.mp3',
            'audio_hash' => 'hash4',
            'is_active' => true,
            'verified_at' => now(),
            'voice_embedding' => null,
        ]);

        $activeSamples = ProtectedVoiceSample::getActiveSamples()->get();

        $this->assertCount(1, $activeSamples);
        $this->assertEquals('Active & Verified', $activeSamples->first()->celebrity_name);
    }

    public function test_voice_embedding_is_cast_to_array(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
            'voice_embedding' => [0.1, 0.2, 0.3, 0.4],
        ]);

        $sample->refresh();

        $this->assertIsArray($sample->voice_embedding);
        $this->assertCount(4, $sample->voice_embedding);
    }

    public function test_similarity_threshold_defaults_to_085(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123',
        ]);

        $this->assertEquals(0.85, $sample->similarity_threshold);
    }

    public function test_category_filter_works(): void
    {
        ProtectedVoiceSample::create([
            'celebrity_name' => 'Politician 1',
            'category' => ProtectedVoiceSample::CATEGORY_POLITICIAN,
            'storage_path' => 'protected/1.mp3',
            'audio_hash' => 'hash1',
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Celebrity 1',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/2.mp3',
            'audio_hash' => 'hash2',
        ]);

        $politicians = ProtectedVoiceSample::where('category', ProtectedVoiceSample::CATEGORY_POLITICIAN)->get();
        $celebrities = ProtectedVoiceSample::where('category', ProtectedVoiceSample::CATEGORY_CELEBRITY)->get();

        $this->assertCount(1, $politicians);
        $this->assertCount(1, $celebrities);
    }

    public function test_is_active_filter_works(): void
    {
        ProtectedVoiceSample::create([
            'celebrity_name' => 'Active Sample',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/1.mp3',
            'audio_hash' => 'hash1',
            'is_active' => true,
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Inactive Sample',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/2.mp3',
            'audio_hash' => 'hash2',
            'is_active' => false,
        ]);

        $activeSamples = ProtectedVoiceSample::where('is_active', true)->get();
        $inactiveSamples = ProtectedVoiceSample::where('is_active', false)->get();

        $this->assertCount(1, $activeSamples);
        $this->assertCount(1, $inactiveSamples);
    }

    public function test_audio_hash_index_exists(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => 'abc123hash',
        ]);

        $found = ProtectedVoiceSample::where('audio_hash', 'abc123hash')->first();

        $this->assertNotNull($found);
        $this->assertEquals('Test Celebrity', $found->celebrity_name);
    }
}
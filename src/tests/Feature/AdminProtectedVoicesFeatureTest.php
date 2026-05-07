<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\ProtectedVoiceSample;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProtectedVoicesFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Spatie\Activitylog\Models\Activity::unsetEventDispatcher();
    }

    public function test_admin_can_list_protected_voices(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Celebrity 1',
            'category' => 'celebrity',
            'storage_path' => 'protected/1.mp3',
            'is_active' => true,
            'verified_at' => now(),
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Politician 1',
            'category' => 'politician',
            'storage_path' => 'protected/2.mp3',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->getJson('/api/admin/protected-voices');

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_admin_can_create_protected_voice(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        Storage::fake('s3');
        Storage::disk('s3')->put('protected/new_voice.mp3', 'audio_content');

        $response = $this->actingAs($admin, 'admin')->postJson('/api/admin/protected-voices', [
            'celebrity_name' => 'New Celebrity',
            'category' => 'celebrity',
            'storage_path' => 'protected/new_voice.mp3',
            'similarity_threshold' => 0.85,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('protected_voice_samples', [
            'celebrity_name' => 'New Celebrity',
            'category' => 'celebrity',
        ]);
    }

    public function test_admin_can_activate_protected_voice(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => 'celebrity',
            'storage_path' => 'protected/test.mp3',
            'voice_embedding' => array_fill(0, 1024, 0.5),
            'is_active' => false,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->patchJson('/api/admin/protected-voices/' . $sample->id . '/activate');

        $response->assertStatus(200);

        $this->assertTrue($sample->fresh()->is_active);
    }

    public function test_admin_can_deactivate_protected_voice(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => 'celebrity',
            'storage_path' => 'protected/test.mp3',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->patchJson('/api/admin/protected-voices/' . $sample->id . '/deactivate');

        $response->assertStatus(200);

        $this->assertFalse($sample->fresh()->is_active);
    }

    public function test_admin_can_verify_protected_voice(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => 'celebrity',
            'storage_path' => 'protected/test.mp3',
            'voice_embedding' => array_fill(0, 1024, 0.5),
            'verified_at' => null,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->patchJson('/api/admin/protected-voices/' . $sample->id . '/verify');

        $response->assertStatus(200);

        $this->assertNotNull($sample->fresh()->verified_at);
    }

    public function test_admin_can_delete_protected_voice(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'To Delete',
            'category' => 'celebrity',
            'storage_path' => 'protected/test.mp3',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->deleteJson('/api/admin/protected-voices/' . $sample->id);

        $response->assertStatus(204);

        $this->assertDatabaseMissing('protected_voice_samples', [
            'id' => $sample->id,
        ]);
    }

    public function test_non_admin_cannot_access_protected_voices_api(): void
    {
        $user = \App\Models\User::create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/admin/protected-voices');

        $response->assertStatus(403);
    }

    public function test_bulk_activate_works(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $sample1 = ProtectedVoiceSample::create([
            'celebrity_name' => 'Celeb 1',
            'category' => 'celebrity',
            'storage_path' => 'protected/1.mp3',
            'voice_embedding' => array_fill(0, 1024, 0.5),
            'is_active' => false,
            'verified_at' => now(),
        ]);

        $sample2 = ProtectedVoiceSample::create([
            'celebrity_name' => 'Celeb 2',
            'category' => 'celebrity',
            'storage_path' => 'protected/2.mp3',
            'voice_embedding' => array_fill(0, 1024, 0.5),
            'is_active' => false,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')->patchJson('/api/admin/protected-voices/bulk-activate', [
            'ids' => [$sample1->id, $sample2->id],
        ]);

        $response->assertStatus(200);

        $this->assertTrue($sample1->fresh()->is_active);
        $this->assertTrue($sample2->fresh()->is_active);
    }

    public function test_protected_voices_filter_by_category(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Celebrity',
            'category' => 'celebrity',
            'storage_path' => 'protected/1.mp3',
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Politician',
            'category' => 'politician',
            'storage_path' => 'protected/2.mp3',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->getJson('/api/admin/protected-voices?category=celebrity');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_protected_voices_filter_by_active_status(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Active Voice',
            'category' => 'celebrity',
            'storage_path' => 'protected/1.mp3',
            'is_active' => true,
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Inactive Voice',
            'category' => 'celebrity',
            'storage_path' => 'protected/2.mp3',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->getJson('/api/admin/protected-voices?is_active=true');

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['celebrity_name' => 'Active Voice']);
    }
}
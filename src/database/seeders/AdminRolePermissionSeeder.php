<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\CrisisKeyword;
use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminRolePermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'users.view',
        'users.edit',
        'users.delete',
        'personas.view',
        'personas.suspend',
        'conversations.view',
        'conversations.flag',
        'subscriptions.view',
        'subscriptions.override',
        'billing.view',
        'billing.refund',
        'moderation.view',
        'moderation.approve',
        'moderation.reject',
        'system.view',
        'system.edit',
        'api-config.view',
        'api-config.edit',
        'analytics.view',
        'grieveResources.manage',
        'announcements.manage',
        'audit-log.view',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(self::PERMISSIONS)
            ->mapWithKeys(fn (string $permission) => [
                $permission => Permission::findOrCreate($permission, 'admin'),
            ]);

        $superAdmin = Role::findOrCreate('Super Admin', 'admin');
        $superAdmin->syncPermissions($permissions->values());

        Role::findOrCreate('Operations Manager', 'admin')->syncPermissions($permissions->only([
            'users.view',
            'users.edit',
            'personas.view',
            'personas.suspend',
            'conversations.view',
            'conversations.flag',
            'subscriptions.view',
            'subscriptions.override',
            'moderation.view',
            'moderation.approve',
            'moderation.reject',
            'analytics.view',
            'grieveResources.manage',
            'announcements.manage',
            'audit-log.view',
        ])->values());

        Role::findOrCreate('Support Agent', 'admin')->syncPermissions($permissions->only([
            'users.view',
            'personas.view',
            'conversations.view',
            'conversations.flag',
            'moderation.view',
        ])->values());

        $admin = AdminUser::firstOrCreate(
            ['email' => 'admin@voicra.local'],
            [
                'name' => 'Voicra Super Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
                'two_factor_recovery_codes' => [Hash::make('VOICRA-LOCAL-RECOVERY')],
                'two_factor_confirmed_at' => now(),
                'is_active' => true,
                'role' => 'Super Admin',
            ],
        );
        $admin->assignRole($superAdmin);

        $this->seedPlans();
        $this->seedCrisisKeywords();
    }

    private function seedPlans(): void
    {
        $plans = [
            ['slug' => 'free', 'display_name' => 'Free', 'monthly_price_usd' => 0, 'annual_price_usd' => 0, 'persona_limit' => 1, 'conversation_limit_per_month' => 30, 'audio_sample_limit' => 1],
            ['slug' => 'remembrance', 'display_name' => 'Remembrance', 'monthly_price_usd' => 9.99, 'annual_price_usd' => 99, 'persona_limit' => 3, 'conversation_limit_per_month' => null, 'audio_sample_limit' => 10],
            ['slug' => 'eternal', 'display_name' => 'Eternal', 'monthly_price_usd' => 24.99, 'annual_price_usd' => 249, 'persona_limit' => null, 'conversation_limit_per_month' => null, 'audio_sample_limit' => null],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan + [
                'max_voice_clone_duration_seconds' => 600,
                'features' => [],
                'is_active' => true,
            ]);
        }
    }

    private function seedCrisisKeywords(): void
    {
        foreach (['die', 'kill', 'suicide', 'end it', "can't go on", 'no reason to live', 'hurt myself'] as $keyword) {
            CrisisKeyword::updateOrCreate(['keyword' => $keyword], ['is_active' => true]);
        }
    }
}

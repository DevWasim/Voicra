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
            [
                'slug' => 'free', 
                'name' => 'Free', 
                'monthly_price' => 0, 
                'annual_price' => 0,
            ],
            [
                'slug' => 'remembrance', 
                'name' => 'Remembrance', 
                'monthly_price' => 9.99, 
                'annual_price' => 99,
            ],
            [
                'slug' => 'eternal', 
                'name' => 'Eternal', 
                'monthly_price' => 24.99, 
                'annual_price' => 249,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], [
                'name' => $plan['name'],
                'monthly_price' => $plan['monthly_price'],
                'annual_price' => $plan['annual_price'],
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

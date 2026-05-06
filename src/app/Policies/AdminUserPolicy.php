<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Policies\Concerns\ChecksAdminPermissions;

class AdminUserPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $admin->hasRole('Super Admin');
    }

    public function view(AdminUser $admin, AdminUser $model): bool
    {
        return $admin->hasRole('Super Admin');
    }

    public function create(AdminUser $admin): bool
    {
        return $admin->hasRole('Super Admin');
    }

    public function update(AdminUser $admin, AdminUser $model): bool
    {
        return $admin->hasRole('Super Admin');
    }

    public function delete(AdminUser $admin, AdminUser $model): bool
    {
        return $admin->hasRole('Super Admin') && $admin->isNot($model);
    }
}

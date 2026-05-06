<?php

namespace App\Policies\Concerns;

use App\Models\AdminUser;

trait ChecksAdminPermissions
{
    protected function allows(AdminUser $admin, string $permission): bool
    {
        return $admin->is_active && $admin->can($permission);
    }
}

<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\GriefResource;
use App\Policies\Concerns\ChecksAdminPermissions;

class GriefResourcePolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'grieveResources.manage');
    }

    public function view(AdminUser $admin, GriefResource $resource): bool
    {
        return $this->allows($admin, 'grieveResources.manage');
    }

    public function create(AdminUser $admin): bool
    {
        return $this->allows($admin, 'grieveResources.manage');
    }

    public function update(AdminUser $admin, GriefResource $resource): bool
    {
        return $this->allows($admin, 'grieveResources.manage');
    }

    public function delete(AdminUser $admin, GriefResource $resource): bool
    {
        return $this->allows($admin, 'grieveResources.manage');
    }
}

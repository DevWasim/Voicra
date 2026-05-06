<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Announcement;
use App\Policies\Concerns\ChecksAdminPermissions;

class AnnouncementPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'announcements.manage');
    }

    public function create(AdminUser $admin): bool
    {
        return $this->allows($admin, 'announcements.manage');
    }

    public function update(AdminUser $admin, Announcement $announcement): bool
    {
        return $this->allows($admin, 'announcements.manage');
    }

    public function delete(AdminUser $admin, Announcement $announcement): bool
    {
        return $this->allows($admin, 'announcements.manage');
    }
}

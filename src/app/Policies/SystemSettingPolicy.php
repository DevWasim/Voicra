<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\SystemSetting;
use App\Policies\Concerns\ChecksAdminPermissions;

class SystemSettingPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'system.view');
    }

    public function view(AdminUser $admin, SystemSetting $setting): bool
    {
        return $this->allows($admin, 'system.view');
    }

    public function update(AdminUser $admin, SystemSetting $setting): bool
    {
        return $this->allows($admin, 'system.edit');
    }
}

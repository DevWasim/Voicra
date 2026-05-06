<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class UserPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'users.view');
    }

    public function view(AdminUser $admin, User $user): bool
    {
        return $this->allows($admin, 'users.view');
    }

    public function update(AdminUser $admin, User $user): bool
    {
        return $this->allows($admin, 'users.edit');
    }

    public function delete(AdminUser $admin, User $user): bool
    {
        return $this->allows($admin, 'users.delete');
    }

    public function deleteAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'users.delete');
    }
}

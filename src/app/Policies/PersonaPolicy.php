<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Persona;
use App\Policies\Concerns\ChecksAdminPermissions;

class PersonaPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'personas.view');
    }

    public function view(AdminUser $admin, Persona $persona): bool
    {
        return $this->allows($admin, 'personas.view');
    }

    public function update(AdminUser $admin, Persona $persona): bool
    {
        return $this->allows($admin, 'personas.suspend');
    }

    public function delete(AdminUser $admin, Persona $persona): bool
    {
        return $admin->hasRole('Super Admin');
    }
}

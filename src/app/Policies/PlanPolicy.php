<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Plan;
use Illuminate\Auth\Access\HandlesAuthorization;

class PlanPolicy
{
    use HandlesAuthorization;

    public function viewAny(AdminUser $user): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function view(AdminUser $user, Plan $plan): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function create(AdminUser $user): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function update(AdminUser $user, Plan $plan): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function delete(AdminUser $user, Plan $plan): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function restore(AdminUser $user, Plan $plan): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function forceDelete(AdminUser $user, Plan $plan): bool
    {
        return $user->hasRole('Super Admin');
    }
}

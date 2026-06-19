<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\User;
use App\Models\UserMemory;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * UserMemoryPolicy.
 *
 * Enforces strict ownership checks for user memory records.
 */
class UserMemoryPolicy
{
    use HandlesAuthorization;

    /**
     * Grant super admin permissions.
     */
    public function before(User|AdminUser $user, string $ability): ?bool
    {
        if ($user instanceof AdminUser && $user->hasRole('Super Admin')) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view any memories.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the specific memory.
     */
    public function view(User $user, UserMemory $memory): bool
    {
        return $user->id === $memory->user_id;
    }

    /**
     * Determine whether the user can create memories.
     */
    public function create(User $user): bool
    {
        return (bool) ($user->activePlan?->has_memory_feature ?? false);
    }

    /**
     * Determine whether the user can update the memory.
     */
    public function update(User $user, UserMemory $memory): bool
    {
        return $user->id === $memory->user_id;
    }

    /**
     * Determine whether the user can delete the memory.
     */
    public function delete(User $user, UserMemory $memory): bool
    {
        return $user->id === $memory->user_id;
    }
}

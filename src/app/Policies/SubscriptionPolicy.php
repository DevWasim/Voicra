<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Subscription;
use App\Policies\Concerns\ChecksAdminPermissions;

class SubscriptionPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'subscriptions.view');
    }

    public function view(AdminUser $admin, Subscription $subscription): bool
    {
        return $this->allows($admin, 'subscriptions.view');
    }

    public function update(AdminUser $admin, Subscription $subscription): bool
    {
        return $this->allows($admin, 'subscriptions.override');
    }
}

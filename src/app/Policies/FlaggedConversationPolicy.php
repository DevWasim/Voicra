<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\FlaggedConversation;
use App\Policies\Concerns\ChecksAdminPermissions;

class FlaggedConversationPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(AdminUser $admin): bool
    {
        return $this->allows($admin, 'moderation.view');
    }

    public function view(AdminUser $admin, FlaggedConversation $item): bool
    {
        return $this->allows($admin, 'moderation.view');
    }

    public function update(AdminUser $admin, FlaggedConversation $item): bool
    {
        return $this->allows($admin, 'moderation.approve') || $this->allows($admin, 'moderation.reject');
    }
}

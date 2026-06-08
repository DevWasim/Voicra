<?php

namespace App\Services;

use App\Models\User;

class PlanLimitService
{
    public static function getLimit(User $user): int
    {
        if ($user->subscription_tier === 'Premium') {
            return 999999;
        }
        
        return 10;
    }
}

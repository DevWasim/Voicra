<?php

namespace App\Services;

use App\Models\User;

class PlanLimitService
{
    public static function getLimit(User $user, string $featureKey = 'max_conversations_per_month'): int
    {
        $limit = $user->getFeatureLimit($featureKey);
        
        // Null means unlimited. 999999 is used by the frontend to represent unlimited.
        if ($limit === null) {
            return 999999;
        }
        
        return $limit;
    }
}

<?php

namespace App\Services;

use App\Exceptions\PlanLimitExceededException;
use App\Models\User;
use App\Models\Plan;
use Illuminate\Support\Facades\Auth;

class PlanLimitService
{
    protected User $user;

    public function __construct()
    {
        $this->user = Auth::user();
    }

    public function getLimitValue(User $user, string $featureKey): ?string
    {
        $plans = Plan::getCached();
        $userPlanSlug = $user->plan ?? 'memory';
        $plan = $plans->firstWhere('slug', $userPlanSlug);
        
        if (!$plan) {
            return null;
        }

        $feature = $plan->activeFeatures->firstWhere('feature_key', $featureKey);
        
        return $feature ? $feature->feature_value : null;
    }

    public function enforcePersonaCreation(): void
    {
        $limit = $this->getLimitValue($this->user, 'max_personas');
        
        if ($limit !== null && $limit !== 'unlimited') {
            if ($this->user->personas()->count() >= (int)$limit) {
                throw new PlanLimitExceededException('You have reached the maximum number of personas allowed on your current plan.');
            }
        }
    }

    public function enforceConversationStart(): void
    {
        $limit = $this->getLimitValue($this->user, 'max_conversations_per_month');
        
        if ($limit !== null && $limit !== 'unlimited') {
            if ($this->user->monthly_conversation_count >= (int)$limit) {
                throw new PlanLimitExceededException('You have reached the maximum number of conversations allowed this month on your current plan.');
            }
        }
    }

    public function enforceVoiceReply(): void
    {
        $voiceEnabled = $this->getLimitValue($this->user, 'voice_enabled');
        
        if ($voiceEnabled !== 'true' && $voiceEnabled !== '1') {
            throw new PlanLimitExceededException('Voice replies are not available on your current plan. Please upgrade to access this feature.');
        }
    }

    public function enforceVoiceUpload(int $bytes): void
    {
        $limitMb = $this->getLimitValue($this->user, 'max_storage_mb');
        
        if ($limitMb !== null && $limitMb !== 'unlimited') {
            $limitBytes = (int)$limitMb * 1024 * 1024;
            if (($this->user->voice_storage_used_bytes + $bytes) > $limitBytes) {
                throw new PlanLimitExceededException('You have exceeded your Voice storage limit on your current plan.');
            }
        }
    }
}

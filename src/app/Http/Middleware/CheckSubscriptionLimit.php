<?php

namespace App\Http\Middleware;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckSubscriptionLimit
{
    private const CACHE_TTL = 300;

    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $user = $request->user();
        
        if (!$user) {
            return $next($request);
        }

        $plan = $this->getUserPlan($user);
        
        if (!$plan) {
            return $next($request);
        }

        $resource = $request->route()?->parameter('resource') 
            ?? $request->input('resource')
            ?? $request->attributes->get('resource')
            ?? $this->detectResourceFromRoute($request);

        $limitCheckResult = $this->checkLimits($user, $plan, $resource, $request);

        if (!$limitCheckResult['allowed']) {
            return response()->json([
                'error' => $limitCheckResult['error_type'],
                'message' => $limitCheckResult['message'],
                'limit' => $limitCheckResult['limit'],
                'current' => $limitCheckResult['current'],
                'upgrade_url' => route('pricing'),
                'can_upgrade' => $this->canUpgrade($user, $plan),
            ], $limitCheckResult['status_code']);
        }

        $response = $next($request);

        if ($response->getStatusCode() === 200 && $this->shouldTrackUsage($resource)) {
            $this->updateUsageStats($user, $resource, $request);
        }

        return $response;
    }

    private function getUserPlan(User $user): ?Plan
    {
        $subscription = $user->subscription('default');
        
        if ($subscription && $subscription->valid()) {
            return $subscription->plan;
        }

        return Plan::where('slug', 'free')->first();
    }

    private function detectResourceFromRoute(Request $request): string
    {
        $uri = $request->route()?->uri() ?? $request->getRequestUri();

        if (str_contains($uri, 'voice-clone') || str_contains($uri, 'voice-cloning')) {
            return 'voice_clone';
        }

        if (str_contains($uri, 'persona')) {
            return 'persona';
        }

        if (str_contains($uri, 'audio') || str_contains($uri, 'sample')) {
            return 'audio_sample';
        }

        if (str_contains($uri, 'conversation') || str_contains($uri, 'message')) {
            return 'conversation';
        }

        if (str_contains($uri, 'synthesize') || str_contains($uri, 'tts')) {
            return 'voice_synthesis';
        }

        return 'unknown';
    }

    private function checkLimits(User $user, Plan $plan, string $resource, Request $request): array
    {
        return match ($resource) {
            'persona' => $this->checkPersonaLimit($user, $plan),
            'audio_sample' => $this->checkAudioSampleLimit($user, $plan, $request),
            'conversation' => $this->checkConversationLimit($user, $plan),
            'voice_synthesis' => $this->checkVoiceSynthesisLimit($user, $plan, $request),
            'voice_clone' => $this->checkVoiceCloneLimit($user, $plan, $request),
            default => ['allowed' => true],
        };
    }

    private function checkPersonaLimit(User $user, Plan $plan): array
    {
        $currentPersonas = $user->personas()
            ->whereNotIn('status', ['draft', 'deleted'])
            ->count();

        $limit = $plan->persona_limit ?? PHP_INT_MAX;

        if ($currentPersonas >= $limit) {
            return [
                'allowed' => false,
                'error_type' => 'persona_limit_exceeded',
                'message' => "You have reached your persona limit ({$limit}). Upgrade to add more.",
                'limit' => $limit,
                'current' => $currentPersonas,
                'status_code' => 403,
            ];
        }

        return ['allowed' => true];
    }

    private function checkAudioSampleLimit(User $user, Plan $plan, Request $request): array
    {
        $personaId = $request->route('persona') 
            ?? $request->input('persona_id')
            ?? $request->input('persona');

        if (!$personaId) {
            return ['allowed' => true];
        }

        $persona = Persona::where('id', $personaId)
            ->where('user_id', $user->id)
            ->first();

        if (!$persona) {
            return [
                'allowed' => false,
                'error_type' => 'persona_not_found',
                'message' => 'Persona not found or access denied',
                'status_code' => 404,
            ];
        }

        $currentSamples = $persona->audioSamples()
            ->whereNotIn('status', ['failed', 'deleted'])
            ->count();

        $limit = $plan->audio_sample_limit ?? PHP_INT_MAX;

        if ($limit !== null && $currentSamples >= $limit) {
            return [
                'allowed' => false,
                'error_type' => 'audio_sample_limit_exceeded',
                'message' => "You have reached your audio sample limit ({$limit}) for this persona. Upgrade to add more.",
                'limit' => $limit,
                'current' => $currentSamples,
                'status_code' => 403,
            ];
        }

        return ['allowed' => true];
    }

    private function checkConversationLimit(User $user, Plan $plan): array
    {
        $limit = $plan->conversation_limit_per_month;

        if ($limit === null) {
            return ['allowed' => true];
        }

        $currentConversations = $user->conversations_this_month 
            ?? $user->conversations()
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count();

        if ($currentConversations >= $limit) {
            return [
                'allowed' => false,
                'error_type' => 'conversation_limit_exceeded',
                'message' => "You have reached your monthly conversation limit ({$limit}). Upgrade for unlimited.",
                'limit' => $limit,
                'current' => $currentConversations,
                'status_code' => 403,
            ];
        }

        return ['allowed' => true];
    }

    private function checkVoiceSynthesisLimit(User $user, Plan $plan, Request $request): array
    {
        $characters = (int) ($request->input('characters', 0));
        
        if ($characters === 0) {
            return ['allowed' => true];
        }

        $monthlyUsage = $this->getMonthlySynthesisUsage($user);
        $limit = $this->getSynthesisLimit($plan);

        if ($limit !== null && ($monthlyUsage + $characters) > $limit) {
            $remaining = max(0, $limit - $monthlyUsage);
            
            return [
                'allowed' => false,
                'error_type' => 'synthesis_limit_exceeded',
                'message' => "Voice synthesis limit exceeded. You have {$remaining} characters remaining this month.",
                'limit' => $limit,
                'current' => $monthlyUsage,
                'status_code' => 403,
            ];
        }

        return ['allowed' => true];
    }

    private function checkVoiceCloneLimit(User $user, Plan $plan, Request $request): array
    {
        if ($plan->max_voice_clone_duration_seconds === null) {
            return ['allowed' => true];
        }

        if ($plan->max_voice_clone_duration_seconds === 0) {
            return [
                'allowed' => false,
                'error_type' => 'voice_clone_not_available',
                'message' => 'Voice cloning is not available on your current plan. Upgrade to enable.',
                'limit' => 0,
                'current' => 0,
                'status_code' => 403,
            ];
        }

        $duration = (int) ($request->input('duration_seconds', 0));
        
        if ($duration === 0) {
            return ['allowed' => true];
        }

        $monthlyUsage = $this->getMonthlyVoiceCloneUsage($user);
        $limit = $plan->max_voice_clone_duration_seconds;

        if (($monthlyUsage + $duration) > $limit) {
            $remaining = max(0, $limit - $monthlyUsage);
            
            return [
                'allowed' => false,
                'error_type' => 'voice_clone_limit_exceeded',
                'message' => "Voice cloning limit exceeded. You have {$remaining} seconds remaining this month.",
                'limit' => $limit,
                'current' => $monthlyUsage,
                'status_code' => 403,
            ];
        }

        return ['allowed' => true];
    }

    private function getMonthlySynthesisUsage(User $user): int
    {
        return \App\Models\ApiUsageLog::where('user_id', $user->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('service', 'elevenlabs')
            ->sum('characters_synthesized');
    }

    private function getMonthlyVoiceCloneUsage(User $user): int
    {
        return \App\Models\ApiUsageLog::where('user_id', $user->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('operation', 'voice_clone')
            ->sum('audio_seconds');
    }

    private function getSynthesisLimit(Plan $plan): ?int
    {
        return match ($plan->slug) {
            'free' => 1000,
            'remembrance' => 50000,
            'eternal' => null,
            default => null,
        };
    }

    private function canUpgrade(User $user, Plan $currentPlan): bool
    {
        $higherPlans = Plan::where('monthly_price_usd', '>', $currentPlan->monthly_price_usd)
            ->where('is_active', true)
            ->exists();

        return $higherPlans;
    }

    private function shouldTrackUsage(string $resource): bool
    {
        return in_array($resource, [
            'conversation',
            'voice_synthesis',
            'voice_clone',
        ]);
    }

    private function updateUsageStats(User $user, string $resource, Request $request): void
    {
        match ($resource) {
            'conversation' => $user->increment('conversations_this_month'),
            default => null,
        };
    }
}
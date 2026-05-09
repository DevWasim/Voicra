<?php

namespace App\Services;

use App\Models\CrisisKeyword;
use App\Models\GriefResource;
use Illuminate\Support\Facades\Cache;

/**
 * CrisisInterventionService
 *
 * Detects crisis keywords in user messages and injects support resources
 * into the chat interface. This is a critical safety feature for a grief
 * memorial application where users may be emotionally vulnerable.
 *
 * Nega: Users in emotional distress need immediate access to professional
 * support. Early intervention can save lives. This is ethically mandatory.
 *
 * @see Voicra Safety Protocol §4.2: https://internal.voicra.com/docs/safety
 */
class CrisisInterventionService
{
    private const CACHE_TTL_SECONDS = 3600;
    private const SCORE_THRESHOLD_CRISIS = 0.6;

    public function checkMessage(string $message): array
    {
        $keywords = $this->getActiveKeywords();
        $score = $this->calculateCrisisScore($message, $keywords);

        return [
            'is_crisis' => $score >= self::SCORE_THRESHOLD_CRISIS,
            'score' => $score,
            'matched_keywords' => $this->getMatchedKeywords($message, $keywords),
            'resources' => $score >= self::SCORE_THRESHOLD_CRISIS
                ? $this->getResources()
                : [],
        ];
    }

    private function getActiveKeywords(): array
    {
        return Cache::remember('crisis_keywords_active', self::CACHE_TTL_SECONDS, function () {
            return CrisisKeyword::where('is_active', true)
                ->pluck('keyword')
                ->map(fn($k) => strtolower(trim($k)))
                ->filter()
                ->toArray();
        });
    }

    private function calculateCrisisScore(string $message, array $keywords): float
    {
        $messageLower = strtolower($message);
        $matchedCount = 0;

        foreach ($keywords as $keyword) {
            if (str_contains($messageLower, $keyword)) {
                $matchedCount++;
            }
        }

        return min(1.0, $matchedCount * 0.25);
    }

    private function getMatchedKeywords(string $message, array $keywords): array
    {
        $messageLower = strtolower($message);
        return array_values(array_filter($keywords, fn($k) => str_contains($messageLower, $k)));
    }

    private function getResources(): array
    {
        return Cache::remember('crisis_resources', self::CACHE_TTL_SECONDS, function () {
            return GriefResource::where('is_active', true)
                ->whereJsonContains('countries', 'US')
                ->orWhereJsonContains('countries', '*')
                ->orderBy('display_order')
                ->limit(3)
                ->get()
                ->map(fn($r) => [
                    'title' => $r->title,
                    'organization' => $r->organization_name,
                    'contact' => $r->url_or_phone,
                    'type' => $r->resource_type,
                ])
                ->toArray();
        });
    }

    public function getHotlineSnippet(): string
    {
        return <<<'HTML'
<div class="crisis-banner fixed bottom-24 left-1/2 -translate-x-1/2 z-50 max-w-lg w-full mx-4">
    <div class="bg-gradient-to-r from-[#7C3AED]/20 via-[#7C3AED]/10 to-transparent border border-[#7C3AED]/30 rounded-2xl p-4 backdrop-blur-xl shadow-[0_0_30px_rgba(124,58,237,0.2)]">
        <div class="flex items-start gap-3">
            <span class="text-2xl">🕊️</span>
            <div class="flex-1">
                <h4 class="text-sm font-bold text-white mb-1">You Don't Have to Carry This Alone</h4>
                <p class="text-xs text-white/70 leading-relaxed mb-3">You're in a safe space, but professional support is available 24/7:</p>
                <div class="space-y-2">
                    <a href="tel:988" class="flex items-center gap-2 bg-[#7C3AED]/20 hover:bg-[#7C3AED]/30 rounded-xl px-3 py-2 transition-colors">
                        <span class="text-base">📞</span>
                        <div>
                            <span class="text-xs font-bold text-white">988 Suicide & Crisis Lifeline</span>
                            <span class="block text-[10px] text-white/50">Call or text 988 — free, 24/7</span>
                        </div>
                    </a>
                    <a href="https://988lifeline.org/chat/" target="_blank" class="flex items-center gap-2 bg-white/5 hover:bg-white/10 rounded-xl px-3 py-2 transition-colors">
                        <span class="text-base">💬</span>
                        <div>
                            <span class="text-xs font-bold text-white">Crisis Text Line</span>
                            <span class="block text-[10px] text-white/50">Text HOME to 741741</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
HTML;
    }
}
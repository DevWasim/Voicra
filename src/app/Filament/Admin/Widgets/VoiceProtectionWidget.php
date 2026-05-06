<?php

namespace App\Filament\Admin\Widgets;

use App\Models\ProtectedVoiceSample;
use App\Services\CelebrityVoiceProtectionService;
use Filament\Widgets\Widget;

class VoiceProtectionWidget extends Widget
{
    protected static string $view = 'filament.admin.widgets.voice-protection';

    protected static ?string $pollingInterval = '300s';

    protected int|string|array $columnSpan = 'half';

    public function getStats(): array
    {
        return [
            'total' => ProtectedVoiceSample::count(),
            'active' => ProtectedVoiceSample::where('is_active', true)->count(),
            'verified' => ProtectedVoiceSample::whereNotNull('verified_at')->count(),
            'pending' => ProtectedVoiceSample::whereNull('verified_at')
                ->whereNotNull('voice_embedding')
                ->count(),
            'categories' => ProtectedVoiceSample::selectRaw('category, COUNT(*) as count')
                ->groupBy('category')
                ->pluck('count', 'category')
                ->toArray(),
        ];
    }

    public function getRecentFlags(): array
    {
        return \App\Models\FlaggedConversation::latest()
            ->where('flag_type', 'like', '%celebrity%')
            ->limit(5)
            ->get()
            ->toArray();
    }
}
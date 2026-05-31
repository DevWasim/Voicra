<?php

namespace App\Filament\Admin\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModerationAnalyticsWidget extends ChartWidget
{
    protected static ?string $heading = 'Moderation Analytics';

    protected int|string|array $columnSpan = 'full';

    protected function getPollingInterval(): ?string
    {
        return null;
    }

    protected function getData(): array
    {
        $labels = ['harmful_content', 'out_of_character', 'abuse_attempt', 'crisis_signal', 'consent_issue'];

        if (! Schema::hasTable('flagged_conversations')) {
            return ['labels' => $labels, 'datasets' => [['label' => 'Flags', 'data' => array_fill(0, count($labels), 0)]]];
        }

        $counts = DB::table('flagged_conversations')
            ->selectRaw('flag_reason, count(*) as aggregate')
            ->where('flagged_at', '>=', now()->subDays(30))
            ->groupBy('flag_reason')
            ->pluck('aggregate', 'flag_reason');

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => '30-day flags by category',
                'data' => collect($labels)->map(fn ($label) => (int) ($counts[$label] ?? 0))->all(),
                'backgroundColor' => '#4f46e5',
            ]],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}

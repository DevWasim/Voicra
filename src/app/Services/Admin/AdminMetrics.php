<?php

namespace App\Services\Admin;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminMetrics
{
    public function userCount(): int
    {
        return $this->tableCount('users');
    }

    public function activePersonaCount(): int
    {
        if (! Schema::hasTable('personas')) {
            return 0;
        }

        return DB::table('personas')
            ->whereIn('status', ['active', 'ready'])
            ->count();
    }

    public function personaRelationshipBreakdown(): array
    {
        if (! Schema::hasTable('personas')) {
            return [];
        }

        return DB::table('personas')
            ->selectRaw('relationship, count(*) as aggregate')
            ->groupBy('relationship')
            ->pluck('aggregate', 'relationship')
            ->toArray();
    }

    public function mrr(): float
    {
        if (! Schema::hasTable('subscriptions') || ! Schema::hasTable('subscription_items')) {
            return 0.0;
        }

        return (float) DB::table('subscriptions')
            ->join('subscription_items', 'subscriptions.id', '=', 'subscription_items.subscription_id')
            ->join('plans', function ($join) {
                $join->on('plans.paddle_price_id_monthly', '=', 'subscription_items.price_id')
                     ->orOn('plans.paddle_price_id_yearly', '=', 'subscription_items.price_id');
            })
            ->whereIn('subscriptions.status', ['active', 'trialing'])
            ->selectRaw('SUM(CASE 
                WHEN subscription_items.price_id = plans.paddle_price_id_yearly THEN plans.annual_price / 12
                ELSE plans.monthly_price
            END) as mrr')
            ->value('mrr') ?? 0.0;
    }

    public function conversationsToday(): int
    {
        if (! Schema::hasTable('conversations')) {
            return 0;
        }

        return DB::table('conversations')
            ->whereDate('created_at', Carbon::today())
            ->count();
    }

    public function voiceClonesPending(): int
    {
        if (! Schema::hasTable('audio_samples')) {
            return 0;
        }

        return DB::table('audio_samples')
            ->whereIn('status', ['pending', 'transcribing'])
            ->count();
    }

    public function moderationQueueCount(): int
    {
        if (! Schema::hasTable('flagged_conversations')) {
            return 0;
        }

        return DB::table('flagged_conversations')
            ->whereIn('status', ['pending', 'under_review', 'escalated'])
            ->count();
    }

    public function apiCostForPeriod(?CarbonInterface $from = null, ?CarbonInterface $to = null): float
    {
        if (! Schema::hasTable('api_usage_logs')) {
            return 0.0;
        }

        $from ??= Carbon::now()->startOfMonth();
        $to ??= Carbon::now()->endOfMonth();

        return (float) DB::table('api_usage_logs')
            ->whereBetween('created_at', [$from, $to])
            ->sum('estimated_cost_usd');
    }

    public function weekOverWeekUsersPercent(): float
    {
        if (! Schema::hasTable('users')) {
            return 0.0;
        }

        $thisWeek = DB::table('users')->where('created_at', '>=', now()->subDays(7))->count();
        $previousWeek = DB::table('users')
            ->whereBetween('created_at', [now()->subDays(14), now()->subDays(7)])
            ->count();

        return $this->percentChange($thisWeek, $previousWeek);
    }

    public function monthOverMonthMrrPercent(): float
    {
        if (! Schema::hasTable('subscriptions') || ! Schema::hasTable('subscription_items')) {
            return 0.0;
        }

        $current = $this->mrr();
        $previous = (float) DB::table('subscriptions')
            ->join('subscription_items', 'subscriptions.id', '=', 'subscription_items.subscription_id')
            ->join('plans', function ($join) {
                $join->on('plans.paddle_price_id_monthly', '=', 'subscription_items.price_id')
                     ->orOn('plans.paddle_price_id_yearly', '=', 'subscription_items.price_id');
            })
            ->whereIn('subscriptions.status', ['active', 'trialing'])
            ->where('subscriptions.created_at', '<', now()->startOfMonth())
            ->selectRaw('SUM(CASE 
                WHEN subscription_items.price_id = plans.paddle_price_id_yearly THEN plans.annual_price / 12
                ELSE plans.monthly_price
            END) as mrr')
            ->value('mrr') ?? 0.0;

        return $this->percentChange($current, $previous);
    }

    public function hourlyConversationsToday(): array
    {
        $hours = array_fill(0, 24, 0);

        if (! Schema::hasTable('conversations')) {
            return $hours;
        }

        DB::table('conversations')
            ->selectRaw('extract(hour from created_at) as hour, count(*) as aggregate')
            ->whereDate('created_at', Carbon::today())
            ->groupBy('hour')
            ->pluck('aggregate', 'hour')
            ->each(function ($count, $hour) use (&$hours): void {
                $hours[(int) $hour] = (int) $count;
            });

        return array_values($hours);
    }

    public function sparkline(string $table, string $dateColumn = 'created_at', int $days = 7): array
    {
        $values = array_fill(0, $days, 0);

        if (! Schema::hasTable($table)) {
            return $values;
        }

        $start = now()->subDays($days - 1)->startOfDay();

        DB::table($table)
            ->selectRaw("date($dateColumn) as day, count(*) as aggregate")
            ->where($dateColumn, '>=', $start)
            ->groupBy('day')
            ->pluck('aggregate', 'day')
            ->each(function ($count, $day) use (&$values, $start): void {
                $offset = $start->diffInDays(Carbon::parse($day), false);
                if ($offset >= 0 && $offset < count($values)) {
                    $values[(int) $offset] = (int) $count;
                }
            });

        return $values;
    }

    private function tableCount(string $table): int
    {
        return Schema::hasTable($table) ? DB::table($table)->count() : 0;
    }

    private function percentChange(float|int $current, float|int $previous): float
    {
        if ((float) $previous === 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}

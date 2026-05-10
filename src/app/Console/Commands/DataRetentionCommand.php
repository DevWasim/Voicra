<?php

namespace App\Console\Commands;

use App\Models\Persona;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\AudioSample;
use App\Models\ApiUsageLog;
use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DataRetentionCommand
 *
 * Implements GDPR Article 5(1)(e) - Storage Limitation principle.
 * Purges data older than 24 months for users who have not been active.
 *
 * Nega: Personal data should not be kept longer than necessary.
 * This command ensures we comply with data retention policies.
 *
 * Usage: php artisan voicro:data-retention [--force]
 */
class DataRetentionCommand extends Command
{
    protected $signature = 'voicra:data-retention {--force}';

    protected $description = 'Purge data older than 24 months per GDPR storage limitation';

    private const RETENTION_MONTHS = 24;
    private const BATCH_SIZE = 500;

    public function handle(): int
    {
        if (!$this->option('force')) {
            $this->warn('Dry-run mode. Use --force to execute.');
            $this->dryRun();
            return self::SUCCESS;
        }

        $this->info('Starting data retention purge (24-month retention)...');

        $cutoff = now()->subMonths(self::RETENTION_MONTHS);
        $this->info("Cutoff date: {$cutoff->toDateTimeString()}");

        $totalDeleted = 0;

        $totalDeleted += $this->purgeApiUsageLogs($cutoff);
        $totalDeleted += $this->purgeAbandonedAudioSamples($cutoff);
        $totalDeleted += $this->purgeAbandonedConversations($cutoff);
        $totalDeleted += $this->pruneDeletedPersonas($cutoff);

        $this->info("Data retention purge complete. Total records deleted: {$totalDeleted}");

        Log::channel('data-retention')->info('Data retention completed', [
            'cutoff_date' => $cutoff->toDateTimeString(),
            'records_deleted' => $totalDeleted,
        ]);

        return self::SUCCESS;
    }

    private function dryRun(): void
    {
        $cutoff = now()->subMonths(self::RETENTION_MONTHS);

        $this->table(
            ['Data Type', 'Records to Delete', 'Description'],
            [
                ['API Usage Logs', ApiUsageLog::where('created_at', '<', $cutoff)->count(), 'Expired usage records'],
                ['Abandoned Audio Samples', AudioSample::where('created_at', '<', $cutoff)
                    ->whereDoesntHave('persona')->count(), 'Orphan audio without persona'],
                ['Abandoned Conversations', Conversation::where('created_at', '<', $cutoff)
                    ->whereDoesntHave('persona')->count(), 'Conversations for deleted personas'],
            ]
        );

        $this->newLine();
        $this->info('Deleted personas (>6 months in trash): ' . Persona::onlyTrashed()
            ->where('deleted_at', '<', now()->subMonths(6))
            ->count());
    }

    private function purgeApiUsageLogs(\Carbon\Carbon $cutoff): int
    {
        $count = ApiUsageLog::where('created_at', '<', $cutoff)->count();
        if ($count > 0) {
            ApiUsageLog::where('created_at', '<', $cutoff)
                ->chunkById(self::BATCH_SIZE, fn ($rows) => $rows->pluck('id')->chunk(100)->each(fn ($ids) => DB::table('api_usage_logs')->whereIn('id', $ids)->delete()));
            $this->info("  Deleted {$count} API usage logs");
        }
        return $count;
    }

    private function purgeAbandonedAudioSamples(\Carbon\Carbon $cutoff): int
    {
        $count = AudioSample::where('created_at', '<', $cutoff)
            ->whereDoesntHave('persona')
            ->count();

        if ($count > 0) {
            AudioSample::where('created_at', '<', $cutoff)
                ->whereDoesntHave('persona')
                ->chunkById(self::BATCH_SIZE, fn ($rows) => $rows->pluck('id')->chunk(100)->each(fn ($ids) => DB::table('audio_samples')->whereIn('id', $ids)->delete()));
            $this->info("  Deleted {$count} abandoned audio samples");
        }
        return $count;
    }

    private function purgeAbandonedConversations(\Carbon\Carbon $cutoff): int
    {
        $count = Conversation::where('created_at', '<', $cutoff)
            ->whereDoesntHave('persona')
            ->count();

        if ($count > 0) {
            Conversation::where('created_at', '<', $cutoff)
                ->whereDoesntHave('persona')
                ->chunkById(self::BATCH_SIZE, fn ($rows) => $rows->pluck('id')->chunk(100)->each(fn ($ids) => DB::table('conversations')->whereIn('id', $ids)->delete()));
            $this->info("  Deleted {$count} abandoned conversations");
        }
        return $count;
    }

    private function pruneDeletedPersonas(\Carbon\Carbon $cutoff): int
    {
        $toPrune = Persona::onlyTrashed()
            ->where('deleted_at', '<', now()->subMonths(6))
            ->count();

        if ($toPrune > 0) {
            Persona::onlyTrashed()
                ->where('deleted_at', '<', now()->subMonths(6))
                ->chunkById(self::BATCH_SIZE, fn ($rows) => $rows->each(fn ($p) => $p->forceDelete()));
            $this->info("  Force-deleted {$toPrune} personas (soft-deleted >6 months ago)");
        }
        return $toPrune;
    }
}
<?php

use App\Jobs\ProcessVoiceNoteJob;
use App\Jobs\TranscribeAudioJob;
use App\Jobs\GenerateEmbeddingsJob;
use App\Jobs\SynthesizeVoiceNoteJob;
use App\Jobs\SynthesizeVoiceJob;
use App\Jobs\CloneVoiceJob;
use App\Jobs\GeneratePersonalitySummaryJob;
use App\Jobs\BroadcastAnnouncementJob;
use App\Jobs\DeletePersonaJob;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Horizon Production Configuration
|--------------------------------------------------------------------------
|
| Production-ready Horizon configuration for high-load:
| - 5 workers split across critical queues
| - Memory-safe job sizes
| - Auto-scaling based on queue depth
|
| NUGA QILINDI: Har bir queue uchun worker soni va memory limit
| optimal CPU utilization va memory management uchun mo'ljalgan.
|
| Deployment: horizon.yml orqali environment-specific config ham bor.
| @see https://laravel.com/docs/11.x/horizon#deploying
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Horizon Domain
    |--------------------------------------------------------------------------
    */
    'domain' => env('HORIZON_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Path
    |--------------------------------------------------------------------------
    */
    'path' => 'horizon',

    /*
    |--------------------------------------------------------------------------
    | Horizon Base URI
    |--------------------------------------------------------------------------
    | Used for internal API calls between services.
    */
    'base_uri' => env('HORIZON_BASE_URI', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Route Middleware
    |--------------------------------------------------------------------------
    */
    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    |
    | Worker Distribution (5 workers total):
    |
    |   [1] synthesis  - Voice synthesis (CPU-heavy, 512MB)
    |       ↓ Queue: synthesize-voice-responses, synthesize-voice-note
    |
    |   [1] embeddings - RAG embeddings (I/O-bound, 256MB)
    |       ↓ Queue: embeddings
    |
    |   [1] transcription - Audio transcription (I/O-bound, 256MB)
    |       ↓ Queue: transcriptions, transcribe-voice-note
    |
    |   [1] default - General tasks (moderate, 256MB)
    |       ↓ Queue: default
    |
    |   [1] critical - System maintenance (low volume, 128MB)
    |       ↓ Queue: critical, notifications, exports
    |
    */

    'waits' => [
        'redis:synthesis' => 60,
        'redis:embeddings' => 90,
        'redis:transcriptions' => 120,
        'redis:critical' => 30,
    ],

    'trimmer' => [
        'keep' => 10080,
        'trim_above' => 40320,
    ],

    'silenced' => [],

    'environments' => [
        'production' => [
            'synthesis' => [
                'connection' => 'redis',
                'queue' => ['synthesis'],
                'balance' => 'auto',
                'autoScaling' => [1, 2],
                'maxProcesses' => 2,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 512,
                'tries' => 2,
                'timeout' => 120,
                'nice' => 5,
            ],

            'embeddings' => [
                'connection' => 'redis',
                'queue' => ['embeddings'],
                'balance' => 'auto',
                'autoScaling' => [1, 3],
                'maxProcesses' => 3,
                'maxJobs' => 250,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 3,
                'timeout' => 180,
                'nice' => 10,
            ],

            'transcriptions' => [
                'connection' => 'redis',
                'queue' => ['transcription', 'voice-notes'],
                'balance' => 'auto',
                'autoScaling' => [1, 4],
                'maxProcesses' => 4,
                'maxJobs' => 500,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 2,
                'timeout' => 300,
                'nice' => 10,
            ],

            'default' => [
                'connection' => 'redis',
                'queue' => ['default'],
                'balance' => 'auto',
                'autoScaling' => [1, 2],
                'maxProcesses' => 2,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 3,
                'timeout' => 60,
                'nice' => 0,
            ],

            'critical' => [
                'connection' => 'redis',
                'queue' => ['critical', 'notifications', 'exports'],
                'balance' => 'simple',
                'processes' => 1,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 128,
                'tries' => 3,
                'timeout' => 300,
                'nice' => 0,
            ],

            // ── Persistent User Memory extraction + summarization ──
            // Isolated queue for memory-related background jobs.
            // Low concurrency to avoid LLM API rate limits.
            'memories' => [
                'connection' => 'redis',
                'queue' => ['memories'],
                'balance' => 'auto',
                'minProcesses' => 1,
                'maxProcesses' => 3,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 3,
                'timeout' => 120,
                'nice' => 10,
            ],
        ],

        'local' => [
            'synthesis' => [
                'connection' => 'redis',
                'queue' => ['synthesis'],
                'balance' => 'auto',
                'autoScaling' => [1, 2],
                'maxProcesses' => 2,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 512,
                'tries' => 2,
                'timeout' => 120,
            ],

            'embeddings' => [
                'connection' => 'redis',
                'queue' => ['embeddings'],
                'balance' => 'simple',
                'processes' => 1,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 3,
                'timeout' => 180,
            ],

            'transcriptions' => [
                'connection' => 'redis',
                'queue' => ['transcription', 'voice-notes'],
                'balance' => 'simple',
                'processes' => 1,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 2,
                'timeout' => 300,
            ],

            'default' => [
                'connection' => 'redis',
                'queue' => ['default'],
                'balance' => 'simple',
                'processes' => 1,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 3,
                'timeout' => 60,
            ],

            'critical' => [
                'connection' => 'redis',
                'queue' => ['critical', 'notifications', 'exports'],
                'balance' => 'simple',
                'processes' => 1,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 128,
                'tries' => 3,
                'timeout' => 300,
            ],

            // ── Persistent User Memory extraction + summarization ──
            'memories' => [
                'connection' => 'redis',
                'queue' => ['memories'],
                'balance' => 'auto',
                'minProcesses' => 1,
                'maxProcesses' => 3,
                'maxJobs' => 0,
                'maxTime' => 0,
                'memory' => 256,
                'tries' => 3,
                'timeout' => 120,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Job Metrics Snapshot Model
    |--------------------------------------------------------------------------
    */
    'metrics' => [
        \App\Models\HorizonScreenshot::class => 20160,
    ],

    /*
    |--------------------------------------------------------------------------
    | Fast Disapproval
    |--------------------------------------------------------------------------
    |
    | Jobs that should be fast-approved after processing.
    |
    */
    'fast_disapproval' => [
        SynthesizeVoiceNoteJob::class,
    ],
];
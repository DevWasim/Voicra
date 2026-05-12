<?php
require '/var/www/vendor/autoload.php';
$app = require '/var/www/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$p = App\Models\Persona::find('019e1087-0bd9-71cd-8a5c-c2f89a8c85c5');

echo "hasVoice: " . ($p->hasVoice() ? 'YES' : 'NO') . PHP_EOL;
echo "eleven_voice_id: " . ($p->eleven_voice_id ?? 'NULL') . PHP_EOL;
echo "status: " . $p->status . PHP_EOL;

// Check failed jobs
$failed = DB::table('failed_jobs')->orderByDesc('id')->limit(3)->get(['id','queue','payload','exception','failed_at']);
foreach ($failed as $job) {
    echo PHP_EOL . "--- Failed Job #{$job->id} ({$job->failed_at}) ---" . PHP_EOL;
    echo "Queue: {$job->queue}" . PHP_EOL;
    echo "Exception: " . substr($job->exception, 0, 500) . PHP_EOL;
}

// Check pending jobs on synthesis queue
$pending = DB::table('jobs')->where('queue', 'synthesis')->count();
echo PHP_EOL . "Pending synthesis jobs: {$pending}" . PHP_EOL;

// Check all queue counts
$all = DB::table('jobs')->select('queue', DB::raw('count(*) as cnt'))->groupBy('queue')->get();
echo "All queues: " . json_encode($all) . PHP_EOL;

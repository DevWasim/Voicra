<?php
require '/var/www/vendor/autoload.php';
$app = require '/var/www/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$sample = \App\Models\AudioSample::where('persona_id', '019e1087-0bd9-71cd-8a5c-c2f89a8c85c5')->first();
if ($sample) {
    $sample->update(['status' => 'transcribed', 'quality_score' => 'clean', 'error_message' => null]);
    \App\Jobs\CloneVoiceJob::dispatch($sample->persona);
    echo "Voice cloning job dispatched for Persona ID: " . $sample->persona_id . PHP_EOL;
} else {
    echo "Sample not found." . PHP_EOL;
}

<?php
// Quick check script
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$msgs = \App\Models\ConversationMessage::where('conversation_id', '019e1ac0-f94e-715e-a42a-a310ccb8e664')
    ->whereNotNull('audio_path')
    ->get();

foreach ($msgs as $m) {
    $disk = \Illuminate\Support\Facades\Storage::disk('s3');
    $size = $disk->exists($m->audio_path) ? $disk->size($m->audio_path) : 'NOT FOUND';
    $ext = pathinfo($m->audio_path, PATHINFO_EXTENSION);
    echo "{$m->id} | {$m->role} | {$ext} | {$size} bytes\n";
}

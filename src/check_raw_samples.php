<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

$samples = \Illuminate\Support\Facades\DB::table('audio_samples')->get();
foreach($samples as $s) {
    echo $s->id . " | persona: " . $s->persona_id . " | status: " . $s->status . PHP_EOL;
}

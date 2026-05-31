<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

foreach(\App\Models\AudioSample::where('status', 'failed')->latest()->take(3)->get() as $s) {
    echo $s->id . " | " . $s->error_message . PHP_EOL;
}

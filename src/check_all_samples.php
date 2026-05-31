<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

foreach(\App\Models\AudioSample::latest()->take(5)->get() as $s) {
    echo $s->id . " | persona_id: " . $s->persona_id . " | status: " . $s->status . " | err: " . $s->error_message . PHP_EOL;
}

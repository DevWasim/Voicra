<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

foreach(\Illuminate\Support\Facades\DB::table('failed_jobs')->get() as $j) {
    echo $j->id . " | " . $j->queue . " | " . substr($j->payload, 0, 100) . PHP_EOL;
}

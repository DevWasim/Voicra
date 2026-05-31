<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

$key = app(\App\Services\ApiKeyResolver::class)->elevenlabsKey();
echo "KEY: " . substr($key, 0, 5) . "...";

<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

try {
    \Illuminate\Support\Facades\Storage::disk('s3')->put('test.txt', 'hello');
    echo "Success! File URL: " . \Illuminate\Support\Facades\Storage::disk('s3')->url('test.txt') . PHP_EOL;
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
}

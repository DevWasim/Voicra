<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

$apiKey = 'sk_4d7eeb8374ecf2add40100f8c454172d7d7d68e516697db6';

$response = Illuminate\Support\Facades\Http::withHeaders([
    'xi-api-key' => $apiKey,
])->get('https://api.elevenlabs.io/v1/voices');

echo "Status: " . $response->status() . "\n";
echo "Body: " . substr($response->body(), 0, 100) . "...\n";

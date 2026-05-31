<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

$apiKey = 'sk_4d7eeb8374ecf2add40100f8c454172d7d7d68e516697db6';
$voiceId = 'pNInz6obpgDQGcFmaJgB';
$responseText = 'Hello world, testing the API key.';

$response = Illuminate\Support\Facades\Http::withHeaders([
    'xi-api-key' => $apiKey,
    'Content-Type' => 'application/json',
    'Accept' => 'audio/mpeg',
])->post("https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}/stream", [
    'text' => $responseText,
    'model_id' => 'eleven_flash_v2_5',
    'voice_settings' => [
        'stability' => 0.65,
        'similarity_boost' => 0.90,
        'style' => 0.25,
        'use_speaker_boost' => true,
    ],
    'output_format' => 'mp3_44100_128',
]);

echo "Status: " . $response->status() . "\n";
echo "Body: " . substr($response->body(), 0, 100) . "...\n";

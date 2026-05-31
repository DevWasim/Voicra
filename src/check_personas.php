<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

foreach(\App\Models\Persona::latest()->take(5)->get() as $p) {
    echo $p->id . " | name: " . $p->name . " | eleven_voice_id: " . $p->eleven_voice_id . PHP_EOL;
}

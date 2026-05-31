<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make("Illuminate\Contracts\Console\Kernel")->bootstrap();

$msgs = App\Models\ConversationMessage::where("role", "persona")->latest()->take(5)->get();
foreach($msgs as $m) {
    echo $m->id . " | " . $m->message_type . " | " . substr($m->content, 0, 40) . PHP_EOL;
}

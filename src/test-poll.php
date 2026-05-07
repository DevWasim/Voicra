<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$w = new \App\Filament\Admin\Widgets\VoicraStatsOverview();
$reflector = new ReflectionMethod($w, 'getPollingInterval');
$reflector->setAccessible(true);
echo "Result: " . var_export($reflector->invoke($w), true) . "\n";

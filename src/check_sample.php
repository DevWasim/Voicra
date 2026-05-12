<?php
require '/var/www/vendor/autoload.php';
$app = require '/var/www/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$samples = \App\Models\AudioSample::where('persona_id', '019e1087-0bd9-71cd-8a5c-c2f89a8c85c5')->get();
foreach ($samples as $s) {
    echo 'Status: ' . $s->status . ' Error: ' . $s->error_message . PHP_EOL;
}

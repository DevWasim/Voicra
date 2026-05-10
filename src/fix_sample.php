<?php

$sample = \App\Models\AudioSample::where('persona_id', '019e1062-cf13-7073-8789-99801a7f754a')->first();
$sample->status = 'pending';
$sample->save();
\App\Jobs\TranscribeAudioJob::dispatch($sample);

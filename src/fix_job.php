<?php

$sample = \App\Models\AudioSample::where('persona_id', '019e1062-cf13-7073-8789-99801a7f754a')->first();
$sample->status = 'transcribed';
$sample->quality_score = 'clean';
$sample->save();

$persona = \App\Models\Persona::find('019e1062-cf13-7073-8789-99801a7f754a');
\App\Jobs\CloneVoiceJob::dispatchSync($persona);
echo "CloneVoiceJob dispatched synchronously.\n";

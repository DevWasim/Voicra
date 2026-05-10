<?php
$personaId = '019e1062-cf13-7073-8789-99801a7f754a';
$persona = \App\Models\Persona::find($personaId);
$persona->eleven_voice_id = 'mocked_voice_id_12345';
$persona->save();

foreach($persona->audioSamples as $sample) {
    $sample->status = 'cloned';
    $sample->save();
}

echo "Persona updated with mocked voice ID.\n";

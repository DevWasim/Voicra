<?php
$personaId = '019e1062-cf13-7073-8789-99801a7f754a';
$persona = \App\Models\Persona::find($personaId);
$audioSamples = $persona->audioSamples;
$hasAudio = $audioSamples->isNotEmpty();
$allAudioFailed = $hasAudio && $audioSamples->every(fn($s) => $s->status === 'failed');

echo "Has Audio: " . ($hasAudio ? 'true' : 'false') . "\n";
echo "All Audio Failed: " . ($allAudioFailed ? 'true' : 'false') . "\n";
foreach($audioSamples as $s) {
    echo "Sample {$s->id} Status: {$s->status}\n";
}

$component = new \App\Livewire\Onboarding\BuildingMemorial();
$component->persona = $persona;
$component->checkProgress();
print_r($component->progress);

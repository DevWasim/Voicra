<x-filament-panels::page.simple>
    <div class="voicra-login-wordmark">
        <div class="voicra-login-mark">Voicra</div>
        <p>Control your memorial universe</p>
    </div>

    @if (filament()->hasRegistration())
        {{ $this->registerAction }}
    @endif

    <x-filament-panels::form wire:submit="authenticate">
        {{ $this->form }}

        <x-filament-panels::form.actions
            :actions="$this->getCachedFormActions()"
            :full-width="$this->hasFullWidthFormActions()"
        />
    </x-filament-panels::form>
</x-filament-panels::page.simple>

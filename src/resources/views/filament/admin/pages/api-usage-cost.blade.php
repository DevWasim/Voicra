<x-filament-panels::page>
    <x-filament::section>
        {{ $this->form }}
    </x-filament::section>

    @php
        $summary = collect($this->summary());
        $total = $this->totalCost();
        $budget = $this->budget();
    @endphp

    @if ($budget > 0 && $total >= $budget)
        <div class="rounded-lg bg-red-50 p-4 text-red-900">Monthly API spend has exceeded the configured budget.</div>
    @elseif ($budget > 0 && $total >= $budget * .8)
        <div class="rounded-lg bg-amber-50 p-4 text-amber-900">Monthly API spend is above 80% of budget.</div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @php
            $engine = app(\App\Services\Admin\SettingStore::class)->get('api', 'transcription_engine', 'webspeech');
            $services = ['claude' => 'Claude API', 'elevenlabs' => 'ElevenLabs', 'openai' => 'OpenAI Embeddings'];
            if ($engine === 'whisper') {
                $services['whisper'] = 'Whisper Transcription';
            }
        @endphp
        @foreach ($services as $service => $label)
            @php($item = $summary->get($service))
            <x-filament::section>
                <x-slot name="heading">{{ $label }}</x-slot>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-gray-500">Requests</dt><dd>{{ number_format((int) ($item->requests ?? 0)) }}</dd></div>
                    <div><dt class="text-gray-500">Input tokens</dt><dd>{{ number_format((int) ($item->input_tokens ?? 0)) }}</dd></div>
                    <div><dt class="text-gray-500">Output tokens</dt><dd>{{ number_format((int) ($item->output_tokens ?? 0)) }}</dd></div>
                    <div><dt class="text-gray-500">Characters</dt><dd>{{ number_format((int) ($item->characters ?? 0)) }}</dd></div>
                    <div><dt class="text-gray-500">Audio minutes</dt><dd>{{ number_format(((int) ($item->audio_seconds ?? 0)) / 60, 1) }}</dd></div>
                    <div><dt class="text-gray-500">Estimated cost</dt><dd>${{ number_format((float) ($item->cost ?? 0), 2) }}</dd></div>
                </dl>
            </x-filament::section>
        @endforeach

        @if ($engine === 'webspeech')
            <x-filament::section>
                <x-slot name="heading">Transcription</x-slot>
                <p class="font-medium" style="color: #8fada8;">Browser-native transcription is active — $0.00 cost this month</p>
            </x-filament::section>
        @endif

        <x-filament::section>
            <x-slot name="heading">Total Estimated Cost</x-slot>
            <p class="text-3xl font-semibold">${{ number_format($total, 2) }}</p>
            <p class="mt-2 text-sm text-gray-500">Budget line: ${{ number_format($budget, 2) }}</p>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">Top Claude Cost Users</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="py-2">Name</th>
                        <th>Email</th>
                        <th>Plan</th>
                        <th>Tokens</th>
                        <th>Cost</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->topUsers() as $user)
                        <tr class="border-b">
                            <td class="py-2">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ ucfirst($user->subscription_tier) }}</td>
                            <td>{{ number_format((int) $user->tokens) }}</td>
                            <td>${{ number_format((float) $user->cost, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>

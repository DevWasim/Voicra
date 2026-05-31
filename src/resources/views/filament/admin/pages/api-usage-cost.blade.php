<x-filament-panels::page>
    <div class="admin-stack-lg">
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        @php
            $summary = collect($this->summary());
            $total = $this->totalCost();
            $budget = $this->budget();
        @endphp

        @if ($budget > 0 && $total >= $budget)
            <div class="admin-alert admin-alert-danger">
                <x-heroicon-o-exclamation-triangle />
                <span>Monthly API spend has exceeded the configured budget.</span>
            </div>
        @elseif ($budget > 0 && $total >= $budget * .8)
            <div class="admin-alert admin-alert-warning">
                <x-heroicon-o-exclamation-triangle />
                <span>Monthly API spend is above 80% of budget.</span>
            </div>
        @endif

        <div class="admin-cost-grid">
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
                    <dl class="admin-data-list">
                        <div class="admin-data-list-row"><dt>Requests</dt><dd>{{ number_format((int) ($item->requests ?? 0)) }}</dd></div>
                        <div class="admin-data-list-row"><dt>Input tokens</dt><dd>{{ number_format((int) ($item->input_tokens ?? 0)) }}</dd></div>
                        <div class="admin-data-list-row"><dt>Output tokens</dt><dd>{{ number_format((int) ($item->output_tokens ?? 0)) }}</dd></div>
                        <div class="admin-data-list-row"><dt>Characters</dt><dd>{{ number_format((int) ($item->characters ?? 0)) }}</dd></div>
                        <div class="admin-data-list-row"><dt>Audio minutes</dt><dd>{{ number_format(((int) ($item->audio_seconds ?? 0)) / 60, 1) }}</dd></div>
                        <div class="admin-data-list-row"><dt>Estimated cost</dt><dd>${{ number_format((float) ($item->cost ?? 0), 2) }}</dd></div>
                    </dl>
                </x-filament::section>
            @endforeach

            @if ($engine === 'webspeech')
                <x-filament::section>
                    <x-slot name="heading">Transcription</x-slot>
                    <p class="admin-muted-copy">Browser-native transcription is active - $0.00 cost this month.</p>
                </x-filament::section>
            @endif

            <x-filament::section>
                <x-slot name="heading">Total Estimated Cost</x-slot>
                <p class="admin-total-value">${{ number_format($total, 2) }}</p>
                <p class="admin-muted-copy mt-2">Budget line: ${{ number_format($budget, 2) }}</p>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">Top Claude Cost Users</x-slot>
            <div class="overflow-x-auto">
                <table class="admin-simple-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Plan</th>
                            <th>Tokens</th>
                            <th>Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->topUsers() as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ ucfirst($user->subscription_tier) }}</td>
                                <td>{{ number_format((int) $user->tokens) }}</td>
                                <td>${{ number_format((float) $user->cost, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="admin-empty">No Claude usage found for the selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

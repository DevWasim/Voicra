<x-filament-panels::page>
    <div class="admin-stack" wire:poll.30s>
        @forelse ($this->entries() as $conversation)
            <x-filament::section>
                <div class="admin-crisis-card">
                    <div class="admin-crisis-content">
                        <div class="admin-crisis-head">
                            <span class="admin-crisis-name">{{ $conversation->user?->name }}</span>
                            <span class="admin-crisis-time">{{ optional($conversation->crisis_detected_at)->diffForHumans() }}</span>
                            <x-filament::badge color="danger">Potential crisis signal</x-filament::badge>
                        </div>
                        <p class="admin-crisis-copy">{{ $conversation->crisis_trigger_excerpt ?: $conversation->messages->first()?->content }}</p>
                    </div>

                    <div class="admin-crisis-actions">
                        <x-filament::button color="success" wire:click="sendWelfareResource('{{ $conversation->id }}')">Send Welfare Resource</x-filament::button>
                        <x-filament::button color="danger" wire:click="flagForReview('{{ $conversation->id }}')">Flag for Human Review</x-filament::button>
                        <x-filament::button color="gray" wire:click="falsePositive('{{ $conversation->id }}')">Log as False Positive</x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p class="admin-empty">No crisis keyword triggers in the last 24 hours.</p>
            </x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>

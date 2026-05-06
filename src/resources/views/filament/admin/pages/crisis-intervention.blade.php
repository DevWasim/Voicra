<x-filament-panels::page>
    <div class="space-y-4" wire:poll.30s>
        @forelse ($this->entries() as $conversation)
            <x-filament::section>
                <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $conversation->user?->name }}</span>
                            <span class="text-sm text-gray-500">{{ optional($conversation->crisis_detected_at)->diffForHumans() }}</span>
                            <x-filament::badge color="danger">Potential crisis signal</x-filament::badge>
                        </div>
                        <p class="mt-2 text-sm text-gray-700">{{ $conversation->crisis_trigger_excerpt ?: $conversation->messages->first()?->content }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-filament::button color="success" wire:click="sendWelfareResource('{{ $conversation->id }}')">Send Welfare Resource</x-filament::button>
                        <x-filament::button color="danger" wire:click="flagForReview('{{ $conversation->id }}')">Flag for Human Review</x-filament::button>
                        <x-filament::button color="gray" wire:click="falsePositive('{{ $conversation->id }}')">Log as False Positive</x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p class="text-sm text-gray-500">No crisis keyword triggers in the last 24 hours.</p>
            </x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>

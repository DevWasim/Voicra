<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Country Coverage</x-slot>

        <div class="grid gap-3 md:grid-cols-4">
            @forelse ($this->coverage() as $country => $count)
                <div @class([
                    'rounded-lg border p-3 text-sm',
                    'bg-[#8fada8]/30 border-[#8fada8]' => $count >= 3,
                    'bg-amber-100 border-amber-300' => $count > 0 && $count < 3,
                ])>
                    <strong>{{ $country }}</strong>
                    <span class="ml-2">{{ $count }} resources</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No active country coverage yet.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

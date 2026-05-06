<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">System Health</x-slot>

        <div class="grid gap-3 md:grid-cols-5">
            @foreach ($this->getHealth() as $name => $health)
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center gap-2">
                        <span @class([
                            'h-2.5 w-2.5 rounded-full',
                            'bg-green-500' => $health['status'] === 'green',
                            'bg-amber-500' => $health['status'] === 'amber',
                            'bg-red-500' => $health['status'] === 'red',
                        ])></span>
                        <span class="font-medium">{{ $name }}</span>
                    </div>
                    <p class="mt-2 text-sm text-gray-500">{{ $health['detail'] }}</p>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

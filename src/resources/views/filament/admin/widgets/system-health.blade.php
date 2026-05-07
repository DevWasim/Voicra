<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-server-stack class="h-5 w-5 text-slate-400" />
                System Health
            </div>
        </x-slot>

        <div class="grid gap-3 md:grid-cols-5">
            @foreach ($this->getHealth() as $name => $health)
                <div class="group relative rounded-lg border border-slate-200 bg-white p-4 transition-all hover:shadow-md">
                    <div class="flex items-center gap-2.5">
                        <span @class([
                            'h-2.5 w-2.5 rounded-full ring-4',
                            'bg-emerald-500 ring-emerald-500/20' => $health['status'] === 'green',
                            'bg-amber-500 ring-amber-500/20' => $health['status'] === 'amber',
                            'bg-red-500 ring-red-500/20' => $health['status'] === 'red',
                        ])></span>
                        <span class="font-semibold text-sm text-slate-900">{{ $name }}</span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500 leading-relaxed">{{ $health['detail'] }}</p>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

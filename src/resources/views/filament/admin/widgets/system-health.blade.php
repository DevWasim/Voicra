<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-server-stack class="h-5 w-5" />
                System Health
            </div>
        </x-slot>

        <div class="admin-health-grid">
            @foreach ($this->getHealth() as $name => $health)
                <div class="admin-health-card">
                    <div class="admin-health-head">
                        <span @class([
                            'admin-status-dot',
                            'admin-status-dot-green' => $health['status'] === 'green',
                            'admin-status-dot-amber' => $health['status'] === 'amber',
                            'admin-status-dot-red' => $health['status'] === 'red',
                        ])></span>
                        <span class="admin-health-name">{{ $name }}</span>
                    </div>
                    <p class="admin-health-detail">{{ $health['detail'] }}</p>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

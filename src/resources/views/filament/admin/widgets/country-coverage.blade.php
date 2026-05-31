<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Country Coverage</x-slot>

        <div class="admin-coverage-grid">
            @forelse ($this->coverage() as $country => $count)
                <div @class([
                    'admin-coverage-card',
                    'admin-coverage-card-success' => $count >= 3,
                    'admin-coverage-card-warning' => $count > 0 && $count < 3,
                ])>
                    <div class="admin-coverage-country">{{ $country }}</div>
                    <div class="admin-coverage-detail">{{ $count }} resources</div>
                </div>
            @empty
                <p class="admin-empty">No active country coverage yet.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

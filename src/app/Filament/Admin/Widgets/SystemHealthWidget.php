<?php

namespace App\Filament\Admin\Widgets;

use App\Services\Admin\SystemHealthService;
use Filament\Widgets\Widget;

class SystemHealthWidget extends Widget
{
    protected static string $view = 'filament.admin.widgets.system-health';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 99;

    protected function getPollingInterval(): ?string
    {
        return null;
    }

    public function getHealth(): array
    {
        return app(SystemHealthService::class)->snapshot();
    }

    /**
     * Livewire 3 removed the magic $refresh method from base components.
     * Filament's polling mechanism calls $refresh, so we provide it explicitly.
     */
    public function refresh(): void
    {
        // No-op: Livewire will automatically re-render the component.
    }
}

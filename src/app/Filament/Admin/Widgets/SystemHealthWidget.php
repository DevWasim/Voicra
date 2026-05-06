<?php

namespace App\Filament\Admin\Widgets;

use App\Services\Admin\SystemHealthService;
use Filament\Widgets\Widget;

class SystemHealthWidget extends Widget
{
    protected static string $view = 'filament.admin.widgets.system-health';

    protected static ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 'full';

    public function getHealth(): array
    {
        return app(SystemHealthService::class)->snapshot();
    }
}

<?php

namespace App\Filament\Admin\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CountryCoverageWidget extends Widget
{
    protected static string $view = 'filament.admin.widgets.country-coverage';

    protected int|string|array $columnSpan = 'full';

    public function coverage(): array
    {
        if (! Schema::hasTable('grief_resources')) {
            return [];
        }

        $coverage = [];

        DB::table('grief_resources')->where('is_active', true)->pluck('countries')->each(function ($countries) use (&$coverage): void {
            foreach ((array) json_decode($countries ?: '[]', true) as $country) {
                $coverage[strtoupper($country)] = ($coverage[strtoupper($country)] ?? 0) + 1;
            }
        });

        return $coverage;
    }
}

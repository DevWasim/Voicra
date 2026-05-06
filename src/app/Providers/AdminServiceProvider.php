<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AdminServiceProvider extends ServiceProvider
{
    public const NAVIGATION_GROUPS = [
        'Safety' => ['icon' => 'heroicon-o-shield-exclamation', 'sort' => 1],
        'People' => ['icon' => 'heroicon-o-users', 'sort' => 2],
        'Revenue' => ['icon' => 'heroicon-o-currency-dollar', 'sort' => 3],
        'System' => ['icon' => 'heroicon-o-cog-6-tooth', 'sort' => 4],
        'Compliance' => ['icon' => 'heroicon-o-clipboard-document-list', 'sort' => 5],
        'Content' => ['icon' => 'heroicon-o-heart', 'sort' => 6],
    ];
}

<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\SystemSetting;

class SettingStore
{
    public function get(string $group, string $name, mixed $default = null): mixed
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $setting = SystemSetting::query()
            ->where('group', $group)
            ->where('name', $name)
            ->first();

        return $setting ? $setting->payload : $default;
    }

    public function put(string $group, string $name, mixed $value): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        SystemSetting::query()->updateOrCreate(
            ['group' => $group, 'name' => $name],
            [
                'payload' => $value,
                'locked' => false,
            ],
        );
    }

    public function allForGroup(string $group): array
    {
        if (! Schema::hasTable('settings')) {
            return [];
        }

        return SystemSetting::query()
            ->where('group', $group)
            ->get()
            ->pluck('payload', 'name')
            ->toArray();
    }
}

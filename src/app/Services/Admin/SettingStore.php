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

        $payload = DB::table('settings')
            ->where('group', $group)
            ->where('name', $name)
            ->value('payload');

        return $payload === null ? $default : json_decode($payload, true);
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

        return DB::table('settings')
            ->where('group', $group)
            ->pluck('payload', 'name')
            ->map(fn ($payload) => json_decode($payload, true))
            ->toArray();
    }
}

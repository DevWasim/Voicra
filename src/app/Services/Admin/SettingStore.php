<?php

namespace App\Services\Admin;

use Illuminate\Support\Carbon;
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

    /**
     * Check if a non-null, non-empty value exists for a given setting.
     */
    public function hasKey(string $group, string $name): bool
    {
        $value = $this->get($group, $name);

        return $value !== null && $value !== '';
    }

    /**
     * Mask a secret key for safe display: shows prefix + last 4 chars.
     * Example: "sk-proj-abc123xyz789" → "sk-••••••••z789"
     */
    public function maskKey(?string $key): string
    {
        if ($key === null || $key === '') {
            return '—';
        }

        $len = strlen($key);

        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        // Detect common prefixes (sk-, gsk_, AIza, xai-, etc.)
        $prefix = '';
        if (preg_match('/^([a-zA-Z]{2,4}[-_])/', $key, $matches)) {
            $prefix = $matches[1];
        }

        $tail = substr($key, -4);
        $maskedLen = $len - strlen($prefix) - 4;

        return $prefix . str_repeat('•', max($maskedLen, 4)) . $tail;
    }

    /**
     * Get the last time a setting was updated.
     */
    public function lastUpdated(string $group, string $name): ?Carbon
    {
        if (! Schema::hasTable('settings')) {
            return null;
        }

        $setting = SystemSetting::query()
            ->where('group', $group)
            ->where('name', $name)
            ->first();

        return $setting?->updated_at ? Carbon::parse($setting->updated_at) : null;
    }
}

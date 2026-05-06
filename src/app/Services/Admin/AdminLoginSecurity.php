<?php

namespace App\Services\Admin;

use App\Models\AdminUser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminLoginSecurity
{
    public function recordFailedAttempt(string $email, string $ip, ?string $userAgent = null): void
    {
        activity('admin-security')
            ->withProperties([
                'email' => $email,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ])
            ->log('admin_login_failed');

        $key = 'voicra-admin-login-failures:' . $ip;
        $attempts = Cache::increment($key);
        Cache::put($key, $attempts, now()->addMinutes(5));

        if ($attempts >= 3) {
            $this->sendSlackAlert($email, $ip, $attempts);
        }
    }

    public function recordSuccessfulAttempt(AdminUser $admin, string $ip): void
    {
        $admin->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->save();

        activity('admin-security')
            ->causedBy($admin)
            ->withProperties(['ip_address' => $ip])
            ->log('admin_login_succeeded');
    }

    private function sendSlackAlert(string $email, string $ip, int $attempts): void
    {
        $webhook = config('services.slack.admin_security_webhook');

        if (! $webhook) {
            Log::warning('Voicra admin login alert threshold reached.', compact('email', 'ip', 'attempts'));

            return;
        }

        Http::timeout(5)->post($webhook, [
            'text' => sprintf('Voicra admin security alert: %d failed login attempts from %s. Last email: %s', $attempts, $ip, $email),
        ]);
    }
}

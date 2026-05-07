<?php

namespace App\Filament\Admin\Pages\Auth;

use App\Models\AdminUser;
use App\Services\Admin\AdminLoginSecurity;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FALaravel\Facade as Google2FA;

class Login extends BaseLogin
{
    protected static string $view = 'filament.admin.pages.auth.login';

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $request = request();
        $ip = (string) $request->ip();
        $email = (string) ($this->form->getState()['email'] ?? '');

        if (RateLimiter::tooManyAttempts($this->limiterKey($ip), 5)) {
            throw ValidationException::withMessages([
                'data.email' => 'Too many admin login attempts. Please wait before trying again.',
            ]);
        }

        $data = $this->form->getState();

        if (! Filament::auth()->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            RateLimiter::hit($this->limiterKey($ip), 60);
            app(AdminLoginSecurity::class)->recordFailedAttempt($email, $ip, $request->userAgent());
            $this->throwFailureValidationException();
        }

        /** @var AdminUser $user */
        $user = Filament::auth()->user();

        if (! $user->is_active || ! $user->has2faConfirmed()) {
            $this->handleFailedLogin($email, $ip, $request);
        }

        if (config('app.env') !== 'local' && ! $this->passesTwoFactorChallenge($user, $data)) {
            $this->handleFailedLogin($email, $ip, $request);
        }

        session()->regenerate();
        RateLimiter::clear($this->limiterKey($ip));
        app(AdminLoginSecurity::class)->recordSuccessfulAttempt($user, $ip);

        return app(LoginResponse::class);
    }

    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getEmailFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getTwoFactorFormComponent(),
                        $this->getRecoveryCodeFormComponent(),
                        $this->getRememberFormComponent(),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getTwoFactorFormComponent(): Component
    {
        return TextInput::make('totp_code')
            ->label('Authenticator code')
            ->placeholder('123456')
            ->numeric()
            ->minLength(6)
            ->maxLength(6)
            ->autocomplete('one-time-code')
            ->extraInputAttributes(['tabindex' => 3]);
    }

    protected function getRecoveryCodeFormComponent(): Component
    {
        return TextInput::make('recovery_code')
            ->label('Recovery code')
            ->helperText('Use only if the authenticator app is unavailable.')
            ->password()
            ->extraInputAttributes(['tabindex' => 4]);
    }

    protected function passesTwoFactorChallenge(AdminUser $user, array $data): bool
    {
        $totp = trim((string) ($data['totp_code'] ?? ''));
        $recovery = trim((string) ($data['recovery_code'] ?? ''));

        if ($totp !== '') {
            try {
                return (bool) Google2FA::verifyKey($user->two_factor_secret, $totp);
            } catch (\Throwable) {
                return false;
            }
        }

        if ($recovery === '') {
            return false;
        }

        $codes = collect($user->two_factor_recovery_codes ?? []);
        $matched = $codes->first(fn (string $hash) => Hash::check($recovery, $hash));

        if (! $matched) {
            return false;
        }

        $user->forceFill([
            'two_factor_recovery_codes' => $codes->reject(fn (string $hash) => $hash === $matched)->values()->all(),
        ])->save();

        return true;
    }

    protected function handleFailedLogin(string $email, string $ip, $request): void
    {
        Filament::auth()->logout();
        RateLimiter::hit($this->limiterKey($ip), 60);
        app(AdminLoginSecurity::class)->recordFailedAttempt($email, $ip, $request->userAgent());

        throw ValidationException::withMessages([
            'data.totp_code' => 'The two-factor challenge could not be verified.',
        ]);
    }

    protected function limiterKey(string $ip): string
    {
        return 'voicra-admin-login:' . $ip;
    }

    public function getHeading(): string
    {
        return 'Voicra';
    }

    public function getSubheading(): string
    {
        return 'Control your memorial universe';
    }
}

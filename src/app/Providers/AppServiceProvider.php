<?php

namespace App\Providers;

use App\Models\AdminUser;
use App\Models\Announcement;
use App\Models\FlaggedConversation;
use App\Models\GriefResource;
use App\Models\Persona;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Models\User;
use App\Observers\PersonaObserver;
use App\Services\ConversationService;
use App\Actions\DeleteUserAccountAction;
use App\Listeners\PaddleEventListener;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Observers\PlanObserver;
use App\Observers\PlanFeatureObserver;
use App\Policies\AdminUserPolicy;
use App\Policies\AnnouncementPolicy;
use App\Policies\FlaggedConversationPolicy;
use App\Policies\GriefResourcePolicy;
use App\Policies\PersonaPolicy;
use App\Policies\SubscriptionPolicy;
use App\Policies\SystemSettingPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // ConversationService and VoiceChatService are autowired by the container
        // (they depend on TranscriptionService, PersonaRAGService and
        // VoiceCloneService), so they must NOT be constructed with `new` here.
        $this->app->singleton(DeleteUserAccountAction::class, function ($app) {
            return new DeleteUserAccountAction();
        });

        // Transcription driver toggle: route the TranscriptionService contract
        // through the manager, which picks ElevenLabs, Deepgram or Whisper at runtime.
        $this->app->bind(
            \App\Services\Contracts\TranscriptionService::class,
            \App\Services\TranscriptionManager::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, string $ability): ?bool {
            if ($user instanceof AdminUser && $user->hasRole('Super Admin')) {
                return true;
            }

            return null;
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Persona::class, PersonaPolicy::class);
        Gate::policy(Subscription::class, SubscriptionPolicy::class);
        Gate::policy(FlaggedConversation::class, FlaggedConversationPolicy::class);
        Gate::policy(GriefResource::class, GriefResourcePolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(AdminUser::class, AdminUserPolicy::class);
        Gate::policy(SystemSetting::class, SystemSettingPolicy::class);

        Persona::observe(PersonaObserver::class);
        Plan::observe(PlanObserver::class);
        PlanFeature::observe(PlanFeatureObserver::class);

        // Register Paddle webhook event subscriber
        \Illuminate\Support\Facades\Event::subscribe(PaddleEventListener::class);
        RateLimiter::for('voicra-admin-login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        if ($this->app->environment('local')) {
            try {
                \Illuminate\Support\Facades\Storage::disk('s3')->buildTemporaryUrlsUsing(function ($path, $expiration, $options) {
                    $url = \Illuminate\Support\Facades\Storage::disk('s3')->getAdapter()->getTemporaryUrl($path, $expiration, $options);
                    return str_replace('http://minio:9000', 'http://localhost:9002', $url);
                });
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::info('S3 temporary URL override failed: ' . $e->getMessage());
            }
        }

        \Illuminate\Support\Facades\Blade::directive('voicraUrl', function ($expression) {
            return "<?php 
                \$url = \Illuminate\Support\Facades\Storage::disk('s3')->temporaryUrl($expression, now()->addHour());
                if (config('app.env') === 'local') {
                    echo str_replace('http://minio:9000', 'http://localhost:9002', \$url);
                } else {
                    echo \$url;
                }
            ?>";
        });
    }
}

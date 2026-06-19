<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Paddle\Billable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Billable, HasFactory, LogsActivity, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'phone',
        'country',
        'timezone',
        'registration_ip',
        'subscription_tier',
        'subscription_status',
        'subscription_ends_at',
        'current_plan_id',
        'notification_preferences',
        'status',
        'two_factor_enabled',
        'conversations_this_month',
        'session_minutes_today',
        'last_session_reset_at',
        'subscription_expires_at',
        'last_login_at',
        'last_login_ip',
        'login_count',
        'last_active_at',
        'free_access',
        'free_access_expires_at',
        'plan',
        'plan_status',
        'monthly_conversation_count',
        'monthly_conversations_reset_at',
        'voice_storage_used_bytes',
        'preferences',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'last_session_reset_at' => 'datetime',
            'subscription_expires_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'conversations_this_month' => 'integer',
            'session_minutes_today' => 'integer',
            'last_login_at' => 'datetime',
            'last_active_at' => 'datetime',
            'login_count' => 'integer',
            'free_access' => 'boolean',
            'free_access_expires_at' => 'datetime',
            'monthly_conversation_count' => 'integer',
            'monthly_conversations_reset_at' => 'datetime',
            'voice_storage_used_bytes' => 'integer',
            'preferences' => 'array',
        ];
    }

    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function audioSamples(): HasManyThrough
    {
        return $this->hasManyThrough(AudioSample::class, Persona::class);
    }

    public function platformMessages(): HasMany
    {
        return $this->hasMany(PlatformMessage::class);
    }

    /**
     * User's persistent cross-session memories.
     *
     * @return HasMany<UserMemory>
     */
    public function memories(): HasMany
    {
        return $this->hasMany(UserMemory::class);
    }

    /**
     * Whether the user's current plan supports persistent cross-session memory.
     *
     * This is a convenience method that checks the plan's has_memory_feature flag.
     * For gate-level checks, use Gate::allows('use-memory') instead.
     *
     * @return bool
     */
    public function hasMemoryFeature(): bool
    {
        return (bool) ($this->currentPlan?->has_memory_feature ?? false);
    }

    /**
     * The Plan this user is currently subscribed to (set by webhook).
     */
    public function currentPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'current_plan_id');
    }

    /**
     * Alias for currentPlan to satisfy the activePlan interface.
     */
    public function activePlan(): BelongsTo
    {
        return $this->currentPlan();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            //->dontSubmitEmptyLogs()
            ->useLogName('people');
    }

    /**
     * Check if the user has premium (paid) access.
     *
     * Priority:
     * 1. Admin-granted free access override
     * 2. Active Paddle subscription (webhook-confirmed subscription_tier)
     * 3. Legacy plan column check
     */
    public function isPremium(): bool
    {
        // Free access override (admin granted)
        if ($this->free_access && (!$this->free_access_expires_at || $this->free_access_expires_at->isFuture())) {
            return true;
        }

        // Paddle/Cashier — webhook-confirmed subscription tier
        if ($this->subscription_tier && !in_array($this->subscription_tier, ['memory', 'free'], true)) {
            // Must also have active or trialing status
            if (in_array($this->subscription_status, ['active', 'trialing', 'past_due'], true)) {
                return true;
            }
            // Still within grace period after cancellation
            if ($this->subscription_ends_at && $this->subscription_ends_at->isFuture()) {
                return true;
            }
        }

        // Legacy plan column (for backward compatibility during migration)
        if ($this->plan && !in_array($this->plan, ['memory', 'free'], true)) {
            return true;
        }

        return false;
    }

    /**
     * Check if user is on the free/memory plan (no paid subscription).
     */
    public function isMemoryPlan(): bool
    {
        return !$this->isPremium();
    }

    /**
     * Check if the user has an active subscription (any status that grants access).
     */
    public function hasActiveSubscription(): bool
    {
        return in_array($this->subscription_status, ['active', 'trialing'], true);
    }

    /**
     * Check if the user is in a grace period (subscription ending but still has access).
     */
    public function isInGracePeriod(): bool
    {
        if (!$this->subscription_ends_at) {
            return false;
        }

        return in_array($this->subscription_status, ['canceled', 'past_due', 'paused'], true)
            && $this->subscription_ends_at->isFuture();
    }

    /**
     * Get a feature limit from the user's current plan.
     * Returns null for unlimited, 0 for no access, or the numeric limit.
     */
    public function getFeatureLimit(string $key): ?int
    {
        $plan = $this->currentPlan;

        if (!$plan) {
            // Default free tier limits (no plan assigned)
            return match ($key) {
                'max_personas' => 1,
                'max_voice_minutes' => 0,
                'max_conversations_per_month' => (int) config('voicra.free_conversation_limit', 30),
                default => 0,
            };
        }

        // Dedicated integer columns on the plan (nullable = unlimited).
        if ($key === 'max_personas') {
            return $plan->max_personas;
        }
        if ($key === 'max_voice_minutes') {
            return $plan->max_voice_minutes;
        }

        // Everything else comes from the plan_features table as a string value.
        $raw = $plan->features()
            ->where('feature_key', $key)
            ->where('is_active', true)
            ->value('feature_value');

        return $this->normalizeFeatureLimit($raw);
    }

    /**
     * Normalize a stored feature_value string into a numeric limit.
     * 'unlimited' (or null/empty) => null (no limit). Numeric strings => int.
     * Non-numeric / boolean-like values => null.
     */
    private function normalizeFeatureLimit($raw): ?int
    {
        if ($raw === null || $raw === '' || strtolower((string) $raw) === 'unlimited') {
            return null;
        }

        if (is_numeric($raw)) {
            return (int) $raw;
        }

        return null;
    }

    /**
     * Whether the user's current plan enables voice cloning.
     * Reads the voice_cloning_enabled feature; premium fallback for plans
     * that don't define the key explicitly.
     */
    public function canCloneVoice(): bool
    {
        $plan = $this->currentPlan;

        if (!$plan) {
            return false; // free / no plan: no cloning
        }

        $value = $plan->features()
            ->where('feature_key', 'voice_cloning_enabled')
            ->where('is_active', true)
            ->value('feature_value');

        if ($value !== null) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        // If the plan doesn't declare the feature, fall back to premium status.
        return $this->isPremium();
    }

    public function hasConversationQuota(): bool
    {
        $limit = $this->getFeatureLimit('max_conversations_per_month');
        if ($limit === null) {
            return true; // unlimited
        }

        return $this->conversations_this_month < $limit;
    }

    public function hasPersonaSlot(): bool
    {
        if ($this->isPremium()) {
            $limit = $this->getFeatureLimit('max_personas');
            if ($limit === null) {
                return true; // unlimited
            }
            return $this->personas()->count() < $limit;
        }

        return $this->personas()->count() < 1;
    }

    public function storageBytesRemaining(): int
    {
        $limitBytes = 31457280; // 30 MB
        return max(0, $limitBytes - $this->voice_storage_used_bytes);
    }
}

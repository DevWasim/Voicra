<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Billable, HasFactory, LogsActivity, Notifiable;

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
            'last_session_reset_at' => 'datetime',
            'subscription_expires_at' => 'datetime',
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            //->dontSubmitEmptyLogs()
            ->useLogName('people');
    }

    public function isMemoryPlan(): bool
    {
        return $this->plan === 'memory';
    }

    public function hasConversationQuota(): bool
    {
        if (!$this->isMemoryPlan()) {
            return true;
        }

        return $this->monthly_conversation_count < 10;
    }

    public function hasPersonaSlot(): bool
    {
        if (!$this->isMemoryPlan()) {
            return true;
        }

        return $this->personas()->count() < 1;
    }

    public function storageBytesRemaining(): int
    {
        $limitBytes = 31457280; // 30 MB
        return max(0, $limitBytes - $this->voice_storage_used_bytes);
    }
}

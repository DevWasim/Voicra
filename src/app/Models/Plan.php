<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Plan — single source of truth for subscription plan configuration.
 *
 * Paddle price IDs, feature limits, trial length, and display configuration
 * are ALL stored here. No Paddle price ID should ever appear hardcoded
 * in a Blade template, Livewire component, or config file.
 */
class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'monthly_price',
        'annual_price',
        'paddle_product_id',
        'paddle_price_id_monthly',
        'paddle_price_id_yearly',
        'has_monthly',
        'has_yearly',
        'max_personas',
        'max_voice_minutes',
        'has_memory_feature',
        'trial_days',
        'cta_label',
        'cta_sublabel',
        'testimonial_text',
        'testimonial_avatar',
        'badge_text',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'annual_price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'has_monthly' => 'boolean',
        'has_yearly' => 'boolean',
        'sort_order' => 'integer',
        'max_personas' => 'integer',
        'max_voice_minutes' => 'integer',
        'has_memory_feature' => 'boolean',
        'trial_days' => 'integer',
    ];

    public function features()
    {
        return $this->hasMany(PlanFeature::class)->orderBy('sort_order');
    }

    public function activeFeatures()
    {
        return $this->hasMany(PlanFeature::class)->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Users currently on this plan.
     */
    public function users()
    {
        return $this->hasMany(User::class, 'current_plan_id');
    }

    /**
     * Find a Plan by its Paddle price ID (monthly or yearly).
     * This is the canonical lookup used by webhook handlers.
     */
    public static function findByPaddlePriceId(?string $priceId): ?self
    {
        if (!$priceId) {
            return null;
        }

        return static::where('paddle_price_id_monthly', $priceId)
            ->orWhere('paddle_price_id_yearly', $priceId)
            ->first();
    }

    /**
     * Get active plans with features, cached for 1 hour.
     * Cache is busted by PlanObserver on save/delete.
     */
    public static function getCached()
    {
        return static::with('activeFeatures')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'monthly_price',
        'annual_price',
        'payment_link_monthly',
        'payment_link_annual',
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
        'sort_order' => 'integer',
    ];

    public function features()
    {
        return $this->hasMany(PlanFeature::class)->orderBy('sort_order');
    }

    public function activeFeatures()
    {
        return $this->hasMany(PlanFeature::class)->where('is_active', true)->orderBy('sort_order');
    }

    public static function getCached()
    {
        return Cache::tags(['plans'])->remember('plans_with_features', 3600, fn() => 
            static::with('activeFeatures')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
        );
    }
}

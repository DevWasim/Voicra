<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingSetting extends Model
{
    protected $fillable = [
        'show_annual_toggle',
        'default_period',
        'section_heading',
    ];

    protected $casts = [
        'show_annual_toggle' => 'boolean',
    ];
}

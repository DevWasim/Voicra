<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class GriefResource extends Model
{
    use LogsActivity;

    protected $fillable = [
        'title',
        'organization_name',
        'countries',
        'languages',
        'resource_type',
        'url_or_phone',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'countries' => 'array',
            'languages' => 'array',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('content');
    }
}

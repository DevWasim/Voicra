<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class SystemSetting extends Model
{
    protected $table = 'settings';

    protected $fillable = ['group', 'name', 'locked', 'payload'];

    protected function casts(): array
    {
        return [
            'locked' => 'boolean',
            'payload' => 'encrypted:json',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['group', 'name', 'payload'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('system');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'admin_user_id',
        'target_audience',
        'target_user_ids',
        'title',
        'body',
        'scheduled_for',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'target_user_ids' => 'array',
            'scheduled_for' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}

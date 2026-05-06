<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrisisKeyword extends Model
{
    protected $fillable = ['keyword', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

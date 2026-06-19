<?php

namespace App\Models;

/**
 * Memorial Model.
 *
 * This model maps to the 'personas' table for semantic consistency
 * with the persistent user memory requirements.
 *
 * @see \App\Models\Persona
 */
class Memorial extends Persona
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'personas';

    /**
     * Alias attribute for deceased_display_name to satisfy requirements.
     */
    public function getDeceasedNameAttribute(): string
    {
        return $this->deceased_display_name ?: $this->name;
    }
}

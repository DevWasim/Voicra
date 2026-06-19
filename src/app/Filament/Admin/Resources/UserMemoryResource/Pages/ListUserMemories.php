<?php

namespace App\Filament\Admin\Resources\UserMemoryResource\Pages;

use App\Filament\Admin\Resources\UserMemoryResource;
use Filament\Resources\Pages\ListRecords;

/**
 * ListUserMemories — Filament listing page for user memories.
 *
 * @see \App\Filament\Admin\Resources\UserMemoryResource
 */
class ListUserMemories extends ListRecords
{
    protected static string $resource = UserMemoryResource::class;
}

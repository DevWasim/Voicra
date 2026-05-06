<?php

namespace App\Filament\Admin\Resources\FlaggedConversationResource\Pages;

use App\Filament\Admin\Resources\FlaggedConversationResource;
use App\Filament\Admin\Widgets\ModerationAnalyticsWidget;
use Filament\Resources\Pages\ListRecords;

class ListFlaggedConversations extends ListRecords
{
    protected static string $resource = FlaggedConversationResource::class;

    protected function getFooterWidgets(): array
    {
        return [
            ModerationAnalyticsWidget::class,
        ];
    }
}

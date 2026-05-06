<?php

namespace App\Jobs;

use App\Models\Announcement;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class BroadcastAnnouncementJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Announcement $announcement)
    {
    }

    public function handle(): void
    {
        $this->announcement->forceFill(['sent_at' => now()])->save();

        activity('content')
            ->performedOn($this->announcement)
            ->log('announcement_broadcasted');
    }
}

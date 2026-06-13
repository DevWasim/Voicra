<?php

namespace App\Observers;

use App\Models\PlanFeature;
use Illuminate\Support\Facades\Cache;

class PlanFeatureObserver
{
    public function saved(PlanFeature $feature): void
    {
        Cache::tags(['plans'])->flush();
    }

    public function deleted(PlanFeature $feature): void
    {
        Cache::tags(['plans'])->flush();
    }
}

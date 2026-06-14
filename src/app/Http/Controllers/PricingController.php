<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Database\Seeders\PlanSeeder;

class PricingController extends Controller
{
    /**
     * Show the /pricing page with plans from the database.
     */
    public function index()
    {
        return view('pricing', ['plans' => $this->plans()]);
    }

    /**
     * Show the landing page (/) with plans from the database.
     */
    public function welcome()
    {
        return view('welcome', ['plans' => $this->plans()]);
    }

    /**
     * Active plans for display. Self-heals: if the plans table has never
     * been seeded in this environment, seed the default plans on the fly
     * so the pricing page never renders empty.
     */
    private function plans()
    {
        $plans = Plan::getCached();

        if ($plans->isEmpty()) {
            try {
                PlanSeeder::provision();
            } catch (\Throwable $e) {
                report($e);
            }

            $plans = Plan::getCached();
        }

        return $plans;
    }
}

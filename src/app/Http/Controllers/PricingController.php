<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Artisan;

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
                (new PlanSeeder())->setContainer(app())->setCommand(
                    new \Illuminate\Console\Command()
                )->run();
            } catch (\Throwable $e) {
                // Fall back to the artisan command (handles command/IO wiring).
                try {
                    Artisan::call('db:seed', ['--class' => PlanSeeder::class, '--force' => true]);
                } catch (\Throwable $inner) {
                    report($inner);
                }
            }

            $plans = Plan::getCached();
        }

        return $plans;
    }
}

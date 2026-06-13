<?php

namespace App\Http\Controllers;

use App\Models\Plan;

class PricingController extends Controller
{
    /**
     * Show the /pricing page with plans from the database.
     */
    public function index()
    {
        $plans = Plan::getCached();

        return view('pricing', ['plans' => $plans]);
    }

    /**
     * Show the landing page (/) with plans from the database.
     */
    public function welcome()
    {
        $plans = Plan::getCached();

        return view('welcome', ['plans' => $plans]);
    }
}

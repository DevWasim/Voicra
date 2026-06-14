<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Subscription Purchase Flow — end-to-end trace
|--------------------------------------------------------------------------
|
| GUEST FLOW:
|   1. Guest visits /pricing and clicks a paid plan CTA.
|   2. pricing.blade.php JS startCheckout(slug, period) navigates the
|      browser to GET /checkout/intent/{planSlug}/{period}.
|   3. CheckoutIntentController@show validates the plan + period + price ID,
|      stores ['checkout_intent' => [...]] in the session, sets
|      session('url.intended') to route('billing.checkout'), and redirects
|      the guest to route('register').
|   4. Guest completes the register form. Register Livewire component calls
|      redirect()->intended(route('dashboard')) which honours url.intended,
|      landing the now-authenticated user on /billing/checkout.
|   5. CheckoutIntentController@launch reads + clears the session intent,
|      resolves the Plan + correct Paddle price ID, and renders
|      checkout-launch.blade.php.
|   6. checkout-launch.blade.php fires the Paddle overlay immediately with
|      the price ID and the authenticated user's email.
|   7. User pays. Paddle sends the subscription.created webhook; the
|      PaddleEventListener updates subscription_tier / subscription_status
|      on the user. The browser redirects to settings.index?tab=subscription.
|
| AUTHENTICATED FLOW:
|   Same as above, but step 3 detects an authenticated user and redirects
|   straight to route('billing.checkout') — no register step.
|
| FREE / MEMORY PLAN:
|   Has no Paddle price ID, so pricing.blade.php renders a plain register
|   link instead of a checkout button — this controller is never reached.
|
*/
class CheckoutIntentController extends Controller
{
    private const VALID_PERIODS = ['monthly', 'annual'];

    /**
     * GET /checkout/intent/{planSlug}/{period}
     *
     * Validate the requested plan + billing period, store the purchase
     * intent in the session, then route the visitor toward checkout
     * (directly if authenticated, via register if a guest).
     */
    public function show(Request $request, string $planSlug, string $period)
    {
        if (!in_array($period, self::VALID_PERIODS, true)) {
            return redirect('/pricing')->with('error', 'That billing period is not available. Please choose monthly or yearly.');
        }

        $plan = Plan::where('slug', $planSlug)->where('is_active', true)->first();

        if (!$plan) {
            return redirect('/pricing')->with('error', 'We could not find that plan. Please choose one of our available plans.');
        }

        $priceId = $period === 'annual'
            ? $plan->paddle_price_id_yearly
            : $plan->paddle_price_id_monthly;

        if (!$priceId) {
            return redirect('/pricing')->with('error', 'That plan isn’t quite ready for purchase yet. Please reach out and we’ll help you find the right fit.');
        }

        session(['checkout_intent' => [
            'plan_slug' => $planSlug,
            'billing_period' => $period,
        ]]);

        if (Auth::check()) {
            return redirect()->route('billing.checkout');
        }

        session()->put('url.intended', route('billing.checkout'));

        return redirect()->route('register');
    }

    /**
     * GET /billing/checkout (auth + verified)
     *
     * Read and clear the stored checkout intent, resolve the Paddle price
     * ID, and render the Paddle overlay launch view. Falls back to the
     * dashboard if no valid intent is present.
     */
    public function launch(Request $request)
    {
        $intent = session('checkout_intent');
        session()->forget('checkout_intent');

        if (!is_array($intent) || empty($intent['plan_slug'])) {
            return redirect()->route('dashboard');
        }

        $period = in_array(($intent['billing_period'] ?? null), self::VALID_PERIODS, true)
            ? $intent['billing_period']
            : 'monthly';

        $plan = Plan::where('slug', $intent['plan_slug'])->where('is_active', true)->first();

        if (!$plan) {
            return redirect()->route('dashboard');
        }

        $priceId = $period === 'annual'
            ? $plan->paddle_price_id_yearly
            : $plan->paddle_price_id_monthly;

        if (!$priceId) {
            return redirect()->route('dashboard');
        }

        return view('checkout-launch', [
            'priceId' => $priceId,
            'customerEmail' => $request->user()->email,
            'plan' => $plan,
            'billingPeriod' => $period,
        ]);
    }
}

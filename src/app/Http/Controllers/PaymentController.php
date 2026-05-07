<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Laravel\Cashier\Exceptions\CustomerCreationFailed;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    private const SESSION_KEY = 'checkout_intent';
    private const MAX_RETRY = 3;
    private const TIMEOUT = 30;


    public function createCheckoutSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_slug' => ['required', 'string', 'exists:plans,slug'],
            'billing_cycle' => ['required', 'in:monthly,annual'],
            'success_url' => ['nullable', 'url'],
            'cancel_url' => ['nullable', 'url'],
        ]);

        $user = $request->user();
        $plan = Plan::where('slug', $validated['plan_slug'])->firstOrFail();

        $this->checkSubscriptionLimits($user, $plan);

        $priceId = $validated['billing_cycle'] === 'annual' 
            ? $this->getAnnualPriceId($plan) 
            : $this->getMonthlyPriceId($plan);

        if (!$priceId) {
            Log::error('PaymentController: Stripe price ID not found', [
                'plan' => $plan->slug,
                'cycle' => $validated['billing_cycle'],
            ]);
            return response()->json([
                'error' => 'Configuration error',
                'message' => 'Unable to process this billing cycle',
            ], 500);
        }

        try {
            $sessionData = $this->buildCheckoutSession($user, $priceId, $plan, $validated);
            $checkoutSession = $user->stripe()->checkout->sessions->create($sessionData);

            session([self::SESSION_KEY => $checkoutSession->id]);

            Log::info('PaymentController: Checkout session created', [
                'user_id' => $user->id,
                'plan' => $plan->slug,
                'session_id' => $checkoutSession->id,
            ]);

            return response()->json([
                'checkout_url' => $checkoutSession->url,
                'session_id' => $checkoutSession->id,
                'expires_at' => now()->addMinutes(30)->toISOString(),
            ]);

        } catch (\Exception $e) {
            Log::error('PaymentController: Checkout failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'plan' => $plan->slug,
            ]);

            return response()->json([
                'error' => 'checkout_failed',
                'message' => 'Unable to create checkout session. Please try again.',
            ], 422);
        }
    }

    public function retrieveCheckoutSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'string'],
        ]);

        $sessionId = $validated['session_id'];
        $user = $request->user();

        try {
            $session = $user->stripe()->checkout->sessions->retrieve($sessionId);

            if ($session->payment_status === 'paid') {
                return response()->json([
                    'status' => 'paid',
                    'subscription_id' => $session->subscription,
                ]);
            }

            if ($session->status === 'expired') {
                return response()->json([
                    'status' => 'expired',
                    'message' => 'Checkout session has expired',
                ], 410);
            }

            return response()->json([
                'status' => 'pending',
                'payment_status' => $session->payment_status,
            ]);

        } catch (\Exception $e) {
            Log::error('PaymentController: Retrieve session failed', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'session_not_found',
                'message' => 'Checkout session not found',
            ], 404);
        }
    }

    public function portal(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (!$user->hasStripeId()) {
            return response()->json([
                'error' => 'no_subscription',
                'message' => 'No active subscription found',
            ], 404);
        }

        try {
            $session = $user->stripe()->billingPortal->sessions->create([
                'return_url' => $request->input('return_url', route('dashboard')),
            ]);

            return response()->json([
                'portal_url' => $session->url,
            ]);

        } catch (\Exception $e) {
            Log::error('PaymentController: Portal failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'portal_failed',
                'message' => 'Unable to access billing portal',
            ], 422);
        }
    }

    public function cancel(Request $request): RedirectResponse
    {
        $sessionId = session(self::SESSION_KEY);
        
        if ($sessionId) {
            session()->forget(self::SESSION_KEY);
        }

        return redirect($request->input('cancel_url', route('pricing')));
    }

    protected function buildCheckoutSession(User $user, string $priceId, Plan $plan, array $validated): array
    {
        $successUrl = $validated['success_url'] ?? config('app.url') . '/billing/success?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = $validated['cancel_url'] ?? config('app.url') . '/billing/cancelled';

        return [
            'mode' => 'subscription',
                    'payment_method_types' => ['card'],
                    'line_items' => [
                        [
                            'price' => $priceId,
                            'quantity' => 1,
                        ],
                    ],
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                    'customer_email' => $user->email,
                    'metadata' => [
                        'user_id' => $user->id,
                        'plan_slug' => $plan->slug,
                        'billing_cycle' => $validated['billing_cycle'],
                        'app_version' => config('app.version', '1.0'),
                    ],
                    'expires_at' => now()->addMinutes(30)->toISOString(),
                    'allow_promotion_codes' => false,
                    'billing_address_collection' => 'required',
                ];
    }

    protected function getMonthlyPriceId(Plan $plan): ?string
    {
        return match ($plan->slug) {
            'free' => null,
            'remembrance' => config('voicra.stripe.remembrance_monthly_price_id'),
            'eternal' => config('voicra.stripe.eternal_monthly_price_id'),
            default => null,
        };
    }

    protected function getAnnualPriceId(Plan $plan): ?string
    {
        return match ($plan->slug) {
            'free' => null,
            'remembrance' => config('voicra.stripe.remembrance_annual_price_id'),
            'eternal' => config('voicra.stripe.eternal_annual_price_id'),
            default => null,
        };
    }

    protected function checkSubscriptionLimits(User $user, Plan $plan): void
    {
        if ($user->subscription_tier === 'free') {
            return;
        }

        $currentPlan = $this->getCurrentUserPlan($user);
        
        if ($currentPlan && $currentPlan->slug === $plan->slug) {
            return;
        }

        $personaCount = $user->personas()->count();
        
        if ($plan->persona_limit !== null && $personaCount > $plan->persona_limit) {
            $activePersonas = $user->personas()->where('status', '!=', 'draft')->count();
            
            if ($activePersonas > $plan->persona_limit) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'plan' => "Your current plan allows {$plan->persona_limit} active personas. Please delete some personas before downgrading.",
                ]);
            }
        }
    }

    protected function getCurrentUserPlan(?User $user): ?Plan
    {
        if (!$user || !$user->hasStripeId()) {
            return Plan::where('slug', 'free')->first();
        }

        $subscription = $user->subscription('default');
        
        if (!$subscription || !$subscription->valid()) {
            return Plan::where('slug', 'free')->first();
        }

        return $subscription->plan;
    }
}
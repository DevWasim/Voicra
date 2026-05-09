<?php

namespace App\Livewire;

use App\Models\Plan;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Stripe\Stripe;
use Stripe\Elements;
use Illuminate\Support\Facades\Log;

/**
 * BillingModal
 *
 * Stripe Elements modal for collecting payment details inline.
 * Uses Cashier's unified payment flow with Stripe Elements for PCI compliance.
 *
 * Nega: Embedded payment forms (vs redirect) provide better conversion rates
 * and consistent UX. Stripe Elements is the modern standard for secure
 * card collection without server-side card handling.
 *
 * @see https://stripe.com/docs/payments/elements
 * @see https://laravel.com/docs/cashier#stripe-elements
 */
class BillingModal extends Component
{
    public bool $showModal = false;
    public ?string $selectedPlan = null;
    public ?string $billingCycle = 'monthly';
    public string $clientSecret = '';
    public bool $isLoading = false;
    public ?string $errorMessage = null;

    protected $listeners = [
        'openBillingModal' => 'open',
        'selectPlan' => 'selectPlan',
    ];

    public function open(): void
    {
        $this->showModal = true;
        $this->errorMessage = null;
        $this->initializeElements();
    }

    public function close(): void
    {
        $this->showModal = false;
        $this->clientSecret = '';
        $this->errorMessage = null;
    }

    public function selectPlan(string $planSlug): void
    {
        $this->selectedPlan = $planSlug;
        $this->initializeElements();
    }

    public function setBillingCycle(string $cycle): void
    {
        $this->billingCycle = $cycle;
        $this->initializeElements();
    }

    private function initializeElements(): void
    {
        $this->isLoading = true;
        $this->errorMessage = null;

        try {
            Stripe::setApiKey(config('voicra.stripe.secret'));

            $user = Auth::user();
            $plan = Plan::where('slug', $this->selectedPlan)->firstOrFail();

            $priceId = $this->billingCycle === 'annual'
                ? config('voicra.stripe.eternal_annual_price_id')
                : config('voicra.stripe.eternal_monthly_price_id');

            $appearance = [
                'theme' => 'night',
                'variables' => [
                    'colorPrimary' => '#D6B57A',
                    'colorBackground' => '#1E293B',
                    'colorText' => '#F8F5F2',
                    'colorDanger' => '#EF4444',
                    'fontFamily' => 'system-ui, sans-serif',
                    'borderRadius' => '12px',
                ],
            ];

            $this->dispatch('init-stripe-elements', [
                'clientSecret' => $this->clientSecret,
                'appearance' => $appearance,
            ]);

        } catch (\Exception $e) {
            Log::error('BillingModal: Failed to initialize', ['error' => $e->getMessage()]);
            $this->errorMessage = 'Unable to load payment form. Please try again.';
        } finally {
            $this->isLoading = false;
        }
    }

    public function processPayment(string $paymentIntentClientSecret): void
    {
        $this->isLoading = true;
        $this->errorMessage = null;

        try {
            $this->dispatch('confirm-payment', [
                'clientSecret' => $paymentIntentClientSecret,
            ]);
        } catch (\Exception $e) {
            Log::error('BillingModal: Payment failed', ['error' => $e->getMessage()]);
            $this->errorMessage = 'Payment failed. Please check your card details.';
        } finally {
            $this->isLoading = false;
        }
    }

    public function render()
    {
        $plans = Plan::where('is_active', true)
            ->where('slug', '!=', 'free')
            ->orderBy('monthly_price_usd')
            ->get();

        return view('livewire.billing-modal', [
            'plans' => $plans,
        ]);
    }
}
<?php

namespace App\Livewire;

use App\Models\Plan;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

/**
 * BillingModal
 *
 * Handles the checkout process using Paddle.js overlay checkout.
 * Does not store or process raw card data (keeps app out of PCI scope).
 */
class BillingModal extends Component
{
    public bool $showModal = false;
    public ?string $planSlug = null;
    public string $billingPeriod = 'monthly';
    public ?string $errorMessage = null;

    protected $listeners = [
        'openBillingModal' => 'openForPlan',
    ];

    public function openForPlan(string $slug, string $period = 'monthly')
    {
        $this->planSlug = $slug;
        $this->billingPeriod = $period;
        $this->errorMessage = null;
        $this->showModal = true;
        
        $plan = Plan::where('slug', $this->planSlug)->first();
        
        if (!$plan) {
            $this->errorMessage = 'Invalid plan selected.';
            return;
        }

        $priceId = $this->billingPeriod === 'annual' ? $plan->paddle_price_id_yearly : $plan->paddle_price_id_monthly;
        
        if (!$priceId) {
            $this->errorMessage = 'Pricing is currently unavailable for this plan.';
            Log::error('Paddle price ID missing for plan', ['slug' => $this->planSlug, 'period' => $this->billingPeriod]);
            return;
        }

        $this->dispatch('init-paddle-checkout', [
            'priceId' => $priceId,
            'email' => auth()->user()?->email,
        ]);
    }

    public function close()
    {
        $this->showModal = false;
        $this->errorMessage = null;
    }

    public function render()
    {
        return view('livewire.billing-modal');
    }
}
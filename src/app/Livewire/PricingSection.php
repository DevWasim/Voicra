<?php

namespace App\Livewire;

use App\Models\Plan;
use App\Models\PricingSetting;
use Livewire\Component;

class PricingSection extends Component
{
    public string $billingPeriod = 'monthly';

    public function mount()
    {
        $settings = PricingSetting::first();
        if ($settings) {
            $this->billingPeriod = $settings->default_period ?? 'monthly';
        }
    }

    public function toggleBillingPeriod()
    {
        $this->billingPeriod = $this->billingPeriod === 'monthly' ? 'annual' : 'monthly';
    }

    public function render()
    {
        $settings = PricingSetting::first() ?? new PricingSetting([
            'show_annual_toggle' => true,
            'default_period' => 'monthly',
            'section_heading' => 'Simple, transparent pricing'
        ]);

        $plans = Plan::getCached();

        return view('livewire.pricing-section', [
            'settings' => $settings,
            'plans' => $plans,
        ]);
    }
}

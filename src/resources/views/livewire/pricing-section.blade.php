<div>
    @if($settings->section_heading)
        <h2 class="text-3xl font-bold text-center mb-8">{{ $settings->section_heading }}</h2>
    @endif

    @if($settings->show_annual_toggle)
        <div class="flex justify-center mb-8">
            <div class="bg-gray-100 p-1 rounded-full inline-flex">
                <button 
                    wire:click="toggleBillingPeriod" 
                    class="px-6 py-2 rounded-full text-sm font-semibold transition-colors {{ $billingPeriod === 'monthly' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-900' }}"
                >
                    Monthly
                </button>
                <button 
                    wire:click="toggleBillingPeriod" 
                    class="px-6 py-2 rounded-full text-sm font-semibold transition-colors {{ $billingPeriod === 'annual' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-900' }}"
                >
                    Annual (Save 20%)
                </button>
            </div>
        </div>
    @endif

    <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-8">
        @foreach($plans as $plan)
            <div class="bg-white rounded-2xl border {{ $plan->is_featured ? 'border-indigo-600 shadow-xl relative' : 'border-gray-200 shadow-sm' }} p-8 flex flex-col">
                @if($plan->badge_text)
                    <div class="absolute top-0 right-6 -translate-y-1/2">
                        <span class="bg-indigo-600 text-white text-xs font-bold uppercase tracking-wider py-1 px-3 rounded-full">
                            {{ $plan->badge_text }}
                        </span>
                    </div>
                @endif

                <div class="mb-6">
                    <h3 class="text-xl font-bold text-gray-900">{{ $plan->name }}</h3>
                    @if($plan->tagline)
                        <p class="text-sm text-gray-500 mt-2">{{ $plan->tagline }}</p>
                    @endif
                </div>

                <div class="mb-6">
                    <div class="flex items-baseline text-5xl font-extrabold text-gray-900">
                        ${{ $billingPeriod === 'annual' ? ($plan->annual_price ? number_format($plan->annual_price / 12, 0) : 0) : number_format($plan->monthly_price, 0) }}
                        <span class="text-lg font-medium text-gray-500 ml-1">/mo</span>
                    </div>
                    @if($billingPeriod === 'annual' && $plan->annual_price)
                        <p class="text-sm text-gray-500 mt-1">Billed ${{ number_format($plan->annual_price, 0) }} yearly</p>
                    @endif
                </div>

                @php
                    $priceId = $billingPeriod === 'annual' && $plan->paddle_price_id_yearly 
                        ? $plan->paddle_price_id_yearly 
                        : $plan->paddle_price_id_monthly;
                @endphp

                <button wire:click="$dispatch('openBillingModal', { slug: '{{ $plan->slug }}', period: '{{ $billingPeriod }}' })" 
                   class="w-full block text-center py-3 px-4 rounded-xl font-semibold transition-colors {{ $plan->is_featured ? 'bg-indigo-600 hover:bg-indigo-700 text-white' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700' }}">
                    {{ $plan->cta_label }}
                </button>
                
                @if($plan->cta_sublabel)
                    <p class="text-xs text-center text-gray-500 mt-3">{{ $plan->cta_sublabel }}</p>
                @endif

                <div class="mt-8 flex-grow">
                    <ul class="space-y-4">
                        @foreach($plan->activeFeatures as $feature)
                            <li class="flex items-start">
                                <svg class="h-5 w-5 flex-shrink-0 {{ $feature->is_highlighted ? 'text-amber-500' : 'text-indigo-500' }}" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                </svg>
                                <span class="ml-3 text-sm {{ $feature->is_highlighted ? 'font-semibold text-gray-900' : 'text-gray-600' }}">
                                    {{ $feature->label }}
                                    @if($feature->highlight_note)
                                        <span class="text-gray-400 font-normal">({{ $feature->highlight_note }})</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if($plan->testimonial_text)
                    <div class="mt-8 pt-8 border-t border-gray-100">
                        <div class="flex items-center gap-4">
                            @if($plan->testimonial_avatar)
                                <img src="{{ $plan->testimonial_avatar }}" alt="Avatar" class="h-10 w-10 rounded-full object-cover">
                            @endif
                            <p class="text-sm italic text-gray-600">"{{ $plan->testimonial_text }}"</p>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

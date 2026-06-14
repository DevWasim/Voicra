<div class="text-[#F0F4FF]">
    @if($settings->section_heading)
        <h2 class="text-3xl md:text-4xl font-display font-bold text-center mb-3">{{ $settings->section_heading }}</h2>
        <p class="text-center text-[#8899BB] mb-8 max-w-xl mx-auto">Keep their memory close. Cancel anytime. Yearly plans save ~20%.</p>
    @endif

    @if($settings->show_annual_toggle)
        <div class="flex justify-center mb-10">
            <div class="bg-white/5 border border-white/10 p-1 rounded-full inline-flex">
                <button wire:click="toggleBillingPeriod"
                    class="px-6 py-2 rounded-full text-sm font-semibold transition-all {{ $billingPeriod === 'monthly' ? 'bg-gradient-to-r from-[#F59E0B] to-[#D97706] text-[#1a1a2e] shadow-[0_4px_16px_rgba(245,158,11,0.3)]' : 'text-[#8899BB] hover:text-white' }}">
                    Monthly
                </button>
                <button wire:click="toggleBillingPeriod"
                    class="px-6 py-2 rounded-full text-sm font-semibold transition-all {{ $billingPeriod === 'annual' ? 'bg-gradient-to-r from-[#F59E0B] to-[#D97706] text-[#1a1a2e] shadow-[0_4px_16px_rgba(245,158,11,0.3)]' : 'text-[#8899BB] hover:text-white' }}">
                    Yearly <span class="ml-1 text-[10px] uppercase tracking-wider text-[#7FC7C0]">Save ~20%</span>
                </button>
            </div>
        </div>
    @endif

    <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($plans as $plan)
            @php
                $isFree = in_array($plan->slug, ['free', 'memory'], true) || !$plan->paddle_price_id_monthly;
                $priceId = $billingPeriod === 'annual' && $plan->paddle_price_id_yearly
                    ? $plan->paddle_price_id_yearly
                    : $plan->paddle_price_id_monthly;
                $purchasable = !$isFree && $priceId;
            @endphp
            <div class="relative rounded-3xl p-8 flex flex-col transition-all duration-300 {{ $plan->is_featured ? 'bg-gradient-to-b from-[#F59E0B]/10 to-[#14142B]/60 border border-[#F59E0B]/50 shadow-[0_24px_60px_rgba(0,0,0,0.4)]' : 'bg-gradient-to-b from-[#1C1C3A]/70 to-[#14142B]/40 border border-white/10 hover:border-[#F59E0B]/40' }}">
                @if($plan->badge_text)
                    <div class="absolute -top-3 left-1/2 -translate-x-1/2">
                        <span class="bg-gradient-to-r from-[#F59E0B] to-[#D97706] text-[#1a1a2e] text-[11px] font-bold uppercase tracking-wider py-1 px-4 rounded-full whitespace-nowrap">
                            {{ $plan->badge_text }}
                        </span>
                    </div>
                @endif

                <div class="mb-6">
                    <h3 class="text-xl font-display font-bold text-white">{{ $plan->name }}</h3>
                    @if($plan->tagline)
                        <p class="text-sm text-[#8899BB] mt-2">{{ $plan->tagline }}</p>
                    @endif
                </div>

                <div class="mb-6">
                    <div class="flex items-baseline text-5xl font-display font-extrabold text-white">
                        ${{ $billingPeriod === 'annual' ? ($plan->annual_price ? number_format($plan->annual_price / 12, 0) : 0) : number_format($plan->monthly_price, 0) }}
                        <span class="text-base font-medium text-[#8899BB] ml-1">/mo</span>
                    </div>
                    @if($billingPeriod === 'annual' && $plan->annual_price)
                        <p class="text-sm text-[#7FC7C0] mt-1">Billed ${{ number_format($plan->annual_price, 0) }} yearly</p>
                    @endif
                </div>

                @if($isFree)
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                       class="w-full block text-center py-3 px-4 rounded-xl font-semibold transition-all bg-white/5 hover:bg-white/10 text-white border border-white/10">
                        {{ $plan->cta_label ?? 'Get started' }}
                    </a>
                @elseif($purchasable)
                    <button wire:click="$dispatch('openBillingModal', { slug: '{{ $plan->slug }}', period: '{{ $billingPeriod }}' })"
                       class="w-full block text-center py-3 px-4 rounded-xl font-semibold transition-all {{ $plan->is_featured ? 'bg-gradient-to-r from-[#F59E0B] to-[#D97706] text-[#1a1a2e] shadow-[0_4px_20px_rgba(245,158,11,0.35)] hover:shadow-[0_6px_30px_rgba(245,158,11,0.5)]' : 'bg-white/5 hover:bg-white/10 text-white border border-white/10' }}">
                        {{ $plan->cta_label ?? 'Upgrade' }}
                    </button>
                @else
                    <button type="button" disabled
                       class="w-full block text-center py-3 px-4 rounded-xl font-semibold bg-white/5 text-[#8899BB] border border-white/10 cursor-not-allowed">
                        Coming soon
                    </button>
                @endif

                @if($plan->cta_sublabel)
                    <p class="text-xs text-center text-[#8899BB] mt-3">{{ $plan->cta_sublabel }}</p>
                @endif

                <div class="mt-8 flex-grow">
                    <ul class="space-y-4">
                        @foreach($plan->activeFeatures as $feature)
                            <li class="flex items-start">
                                <svg class="h-5 w-5 flex-shrink-0 {{ $feature->is_highlighted ? 'text-[#F59E0B]' : 'text-[#7FC7C0]' }}" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                </svg>
                                <span class="ml-3 text-sm {{ $feature->is_highlighted ? 'font-semibold text-white' : 'text-[#8899BB]' }}">
                                    {{ $feature->label }}
                                    @if($feature->highlight_note)
                                        <span class="text-[#8899BB]/60 font-normal">({{ $feature->highlight_note }})</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if($plan->testimonial_text)
                    <div class="mt-8 pt-6 border-t border-white/10">
                        <div class="flex items-center gap-4">
                            @if($plan->testimonial_avatar)
                                <img src="{{ $plan->testimonial_avatar }}" alt="Avatar" class="h-10 w-10 rounded-full object-cover">
                            @endif
                            <p class="text-sm italic text-[#8899BB]">"{{ $plan->testimonial_text }}"</p>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

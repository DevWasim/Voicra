<x-layouts.app>
<div class="container" style="max-width: 800px; margin: 40px auto; padding: 20px; text-align: center;">
    <h1>Pricing</h1>
    <p class="subtitle">Choose a plan that works best for preserving your memories.</p>

    <div class="pricing-grid" style="display: flex; gap: 20px; justify-content: center; margin-top: 40px;">
        @foreach(config('voicra.pricing') as $key => $plan)
            <div class="pricing-card" style="border: 1px solid #ddd; border-radius: 8px; padding: 20px; flex: 1;">
                <h2>{{ $plan['name'] }}</h2>
                <div class="price" style="font-size: 2rem; margin: 20px 0;">
                    ${{ $plan['price'] }} <span style="font-size: 1rem; color: #666;">/ month</span>
                </div>
                <ul style="list-style: none; padding: 0; text-align: left;">
                    <li>✓ {{ $plan['personas'] === null ? 'Unlimited' : $plan['personas'] }} Personas</li>
                    <li>✓ {{ $plan['conversations_per_month'] === null ? 'Unlimited' : $plan['conversations_per_month'] }} Conversations</li>
                    <li>✓ {{ $plan['voice_responses'] ? 'Voice Responses' : 'Text Only' }}</li>
                </ul>
                <a href="{{ route('register') }}" class="btn-primary" style="display: block; margin-top: 20px;">Get Started</a>
            </div>
        @endforeach
    </div>
</div>
</x-layouts.app>

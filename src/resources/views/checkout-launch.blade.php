<x-layouts.app :title="'Opening checkout — Voicra'">
    <div style="position: fixed; inset: 0; display: flex; flex-direction: column;
                align-items: center; justify-content: center; gap: 18px;
                background: #0D0D1A; color: #f0f4ff; text-align: center; padding: 24px;">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#f5a623"
             stroke-width="2" style="animation: voicra-spin 1s linear infinite;">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        <p style="font-size: 1rem; color: #8899bb; margin: 0;">Opening your secure Paddle checkout…</p>
        <p id="checkout-error" style="display:none; font-size: 0.9rem; color: #f87171; margin: 0;"></p>
    </div>

    <style>
        @keyframes voicra-spin { to { transform: rotate(360deg); } }
    </style>

    <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
    <script>
        window.onload = function () {
            var clientToken = @json(config('cashier.client_side_token'));
            var isSandbox = {{ config('cashier.sandbox') ? 'true' : 'false' }};
            var priceId = @json($priceId);
            var customerEmail = @json($customerEmail);

            var errorEl = document.getElementById('checkout-error');

            if (!clientToken) {
                errorEl.textContent = 'Paddle checkout is not configured. Please contact support.';
                errorEl.style.display = 'block';
                return;
            }

            if (isSandbox) {
                Paddle.Environment.set('sandbox');
            }

            Paddle.Initialize({
                token: clientToken,
                eventCallback: function (event) {
                    if (event.name === 'checkout.completed') {
                        window.location.href = @json(route('settings.index', ['tab' => 'subscription']));
                    }
                    if (event.name === 'checkout.closed') {
                        window.location.href = @json(route('dashboard'));
                    }
                }
            });

            var checkoutConfig = {
                items: [{ priceId: priceId, quantity: 1 }],
            };

            if (customerEmail) {
                checkoutConfig.customer = { email: customerEmail };
            }

            Paddle.Checkout.open(checkoutConfig);
        };
    </script>
</x-layouts.app>

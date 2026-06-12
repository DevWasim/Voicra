<div>
    @if($showModal)
    <div class="fixed inset-0 z-[200] flex items-center justify-center p-4"
         x-data="paddleBillingModal()"
         x-init="initPaddle()">

        <div class="absolute inset-0 bg-[#080c18]/90 backdrop-blur-xl"
             @click="close()"></div>

        <div class="relative w-full max-w-lg bg-[#0f1628] rounded-3xl shadow-[0_0_60px_rgba(0,0,0,0.8)] border border-white/10 overflow-hidden">
            <div class="bg-gradient-to-r from-[#f5a623]/10 to-transparent p-6 border-b border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-display font-bold text-[#f0f4ff]">Complete Your Sanctuary</h2>
                        <p class="text-xs text-[#8899bb]/60 mt-1">Secure payment powered by Paddle</p>
                    </div>
                    <button @click="close()"
                            class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 flex items-center justify-center text-white/40 hover:text-white transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="p-6 space-y-6">
                @if($errorMessage)
                <div class="flex items-center gap-3 p-4 bg-[#f87171]/10 border border-[#f87171]/20 rounded-xl">
                    <svg class="w-5 h-5 text-[#f87171] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="text-sm text-[#f87171]">{{ $errorMessage }}</p>
                </div>
                @endif

                <div x-show="isLoading" class="flex items-center justify-center py-8">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 animate-spin text-[#f5a623]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span class="text-sm text-[#8899bb]">Opening secure Paddle checkout...</span>
                    </div>
                </div>

                <div class="flex items-center justify-center gap-2 text-[10px] text-[#8899bb]/40">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span>256-bit SSL encryption • PCI DSS compliant</span>
                </div>
            </div>
        </div>
    </div>
    @endif

    <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
    <script>
        function paddleBillingModal() {
            return {
                isLoading: true,
                priceId: null,
                email: null,

                initPaddle() {
                    const clientToken = '{{ config('cashier.client_side_token') }}';
                    const isSandbox = {{ config('cashier.sandbox') ? 'true' : 'false' }};
                    
                    if (!clientToken) {
                        this.$wire.set('errorMessage', 'Paddle checkout is not configured.');
                        this.isLoading = false;
                        return;
                    }

                    if (isSandbox) {
                        Paddle.Environment.set('sandbox');
                    }

                    Paddle.Initialize({
                        token: clientToken,
                        eventCallback: (event) => {
                            if (event.name === 'checkout.closed') {
                                this.close();
                            }
                            if (event.name === 'checkout.completed') {
                                window.location.href = '{{ route('settings', ['tab' => 'subscription']) }}';
                            }
                        }
                    });

                    // Listen for Livewire event containing price details
                    Livewire.on('init-paddle-checkout', (data) => {
                        this.priceId = data[0].priceId;
                        this.email = data[0].email;
                        this.openCheckout();
                    });
                },

                openCheckout() {
                    if (!this.priceId) return;

                    this.isLoading = true;
                    
                    let checkoutConfig = {
                        items: [
                            { priceId: this.priceId, quantity: 1 }
                        ],
                    };

                    if (this.email) {
                        checkoutConfig.customer = {
                            email: this.email,
                        };
                    }

                    Paddle.Checkout.open(checkoutConfig);
                },

                close() {
                    this.$wire.close();
                }
            };
        }
    </script>
</div>
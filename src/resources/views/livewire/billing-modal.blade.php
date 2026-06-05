<div>
    @if($showModal)
    <div class="fixed inset-0 z-[200] flex items-center justify-center p-4"
         x-data="billingModal()"
         x-init="$wire.open()">

        <div class="absolute inset-0 bg-[#080c18]/90 backdrop-blur-xl"
             @click="if (!isProcessing) $wire.close()"></div>

        <div class="relative w-full max-w-lg bg-[#0f1628] rounded-3xl shadow-[0_0_60px_rgba(0,0,0,0.8)] border border-white/10 overflow-hidden">
            <div class="bg-gradient-to-r from-[#f5a623]/10 to-transparent p-6 border-b border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-display font-bold text-[#f0f4ff]">Complete Your Sanctuary</h2>
                        <p class="text-xs text-[#8899bb]/60 mt-1">Secure payment powered by Stripe</p>
                    </div>
                    <button wire:click="close"
                            class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 flex items-center justify-center text-white/40 hover:text-white transition-all"
                            :disabled="isProcessing">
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

                <div wire:loading.block class="flex items-center justify-center py-8">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 animate-spin text-[#f5a623]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span class="text-sm text-[#8899bb]">Loading secure payment form...</span>
                    </div>
                </div>

                <div wire:loading.remove class="space-y-4">
                    <div id="stripe-elements-mount" class="min-h-[200px]"></div>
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

    <script>
        function billingModal() {
            return {
                isProcessing: false,

                initStripe() {
                    if (typeof Stripe === 'undefined') {
                        console.error('Stripe.js not loaded');
                        return;
                    }

                    const stripe = Stripe('{{ config('voicra.stripe.key') }}');
                    const elements = stripe.elements({
                        clientSecret: '{{ $clientSecret }}',
                        appearance: {
                            theme: 'night',
                            variables: {
                                colorPrimary: '#f5a623',
                                colorBackground: '#0f1628',
                                colorText: '#f0f4ff',
                                colorDanger: '#f87171',
                                borderRadius: '12px',
                            },
                        },
                    });

                    const paymentElement = elements.create('payment');
                    paymentElement.mount('#stripe-elements-mount');

                    this.$watch('isProcessing', (value) => {
                        document.querySelectorAll('#stripe-elements-mount button').forEach(btn => {
                            btn.disabled = value;
                        });
                    });
                },

                confirmPayment(clientSecret) {
                    this.isProcessing = true;

                    const stripe = Stripe('{{ config('voicra.stripe.key') }}');
                    stripe.confirmPayment({
                        elements: this.elements,
                        confirmParams: {
                            return_url: '{{ route('billing.success') }}',
                        },
                    }).then((result) => {
                        this.isProcessing = false;
                        if (result.error) {
                            this.showError(result.error.message);
                        }
                    });
                },

                showError(message) {
                    this.$wire.set('errorMessage', message);
                },
            };
        }

        document.addEventListener('livewire:init', () => {
            Livewire.on('init-stripe-elements', (data) => {
                setTimeout(() => billingModal().initStripe(), 100);
            });
        });
    </script>
</div>
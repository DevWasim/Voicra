<div class="card-premium fade-enter shadow-[0_30px_100px_rgba(0,0,0,0.8)]">
    <form wire:submit="login" class="space-y-6">
        <!-- Email Address -->
        <div>
            <label class="label-premium">Email Address</label>
            <input 
                wire:model="email" 
                type="email" 
                class="input-premium" 
                placeholder="you@example.com" 
                required 
                autofocus 
                autocomplete="username" 
            />
            @error('email') <span class="text-xs text-[#EF4444] mt-2 block tracking-tight">{{ $message }}</span> @enderror
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-2">
                <label class="label-premium mb-0">Password</label>
                @if (Route::has('password.request'))
                    <a class="text-[10px] uppercase tracking-widest text-[#D6B57A]/60 hover:text-[#D6B57A] transition-colors" href="{{ route('password.request') }}">
                        Forgot?
                    </a>
                @endif
            </div>
            <input 
                wire:model="password" 
                type="password" 
                class="input-premium" 
                placeholder="••••••••" 
                required 
                autocomplete="current-password" 
            />
            @error('password') <span class="text-xs text-[#EF4444] mt-2 block tracking-tight">{{ $message }}</span> @enderror
        </div>

        <!-- Remember Me -->
        <div class="flex items-center">
            <label class="flex items-center gap-3 cursor-pointer group">
                <div class="relative flex items-center h-5">
                    <input type="checkbox" wire:model="remember" class="peer hidden" id="remember">
                    <div class="w-4 h-4 rounded border border-white/20 peer-checked:bg-[#D6B57A] peer-checked:border-[#D6B57A] transition-all flex items-center justify-center">
                        <svg class="w-2.5 h-2.5 text-[#0F172A] scale-0 peer-checked:scale-100 transition-transform" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    </div>
                </div>
                <span class="text-xs text-[#B8C0CC] group-hover:text-white transition-colors">Keep me signed in</span>
            </label>
        </div>

        <div class="pt-4 flex flex-col gap-4">
            <button type="submit" class="btn-pill btn-gold w-full py-4 text-sm shadow-[0_10px_25px_rgba(214,181,122,0.15)]">
                <span wire:loading.remove>Enter the Sanctuary</span>
                <span wire:loading class="flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Opening Gates...
                </span>
            </button>
            
            <a href="{{ route('register') }}" class="text-center text-[10px] font-bold text-white/20 hover:text-[#D6B57A] uppercase tracking-[0.2em] py-2 transition-colors">
                Create new account
            </a>
        </div>
    </form>
</div>

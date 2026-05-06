<div class="card-premium fade-enter shadow-[0_30px_100px_rgba(0,0,0,0.8)]">
    <form wire:submit="register" class="space-y-6">
        <!-- Name -->
        <div>
            <label class="label-premium">Full Name</label>
            <input 
                wire:model="name" 
                type="text" 
                class="input-premium" 
                placeholder="John Doe" 
                required 
                autofocus 
                autocomplete="name" 
            />
            @error('name') <span class="text-xs text-[#EF4444] mt-2 block tracking-tight">{{ $message }}</span> @enderror
        </div>

        <!-- Email Address -->
        <div>
            <label class="label-premium">Email Address</label>
            <input 
                wire:model="email" 
                type="email" 
                class="input-premium" 
                placeholder="you@example.com" 
                required 
                autocomplete="username" 
            />
            @error('email') <span class="text-xs text-[#EF4444] mt-2 block tracking-tight">{{ $message }}</span> @enderror
        </div>

        <!-- Password -->
        <div>
            <label class="label-premium">Password</label>
            <input 
                wire:model="password" 
                type="password" 
                class="input-premium" 
                placeholder="••••••••" 
                required 
                autocomplete="new-password" 
            />
            @error('password') <span class="text-xs text-[#EF4444] mt-2 block tracking-tight">{{ $message }}</span> @enderror
        </div>

        <!-- Confirm Password -->
        <div>
            <label class="label-premium">Confirm Password</label>
            <input 
                wire:model="password_confirmation" 
                type="password" 
                class="input-premium" 
                placeholder="••••••••" 
                required 
                autocomplete="new-password" 
            />
            @error('password_confirmation') <span class="text-xs text-[#EF4444] mt-2 block tracking-tight">{{ $message }}</span> @enderror
        </div>

        <div class="pt-4 flex flex-col gap-4">
            <button type="submit" class="btn-pill btn-gold w-full py-4 text-sm shadow-[0_10px_25px_rgba(214,181,122,0.15)]">
                <span wire:loading.remove>Create Account</span>
                <span wire:loading class="flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Creating Sanctuary...
                </span>
            </button>
            
            <a href="{{ route('login') }}" class="text-center text-[10px] font-bold text-white/20 hover:text-[#D6B57A] uppercase tracking-[0.2em] py-2 transition-colors">
                Already have an account?
            </a>
        </div>
    </form>
</div>

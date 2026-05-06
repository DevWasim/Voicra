<div class="max-w-2xl mx-auto fade-enter">
    <!-- Page Header -->
    <div class="mb-8">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-white/30 hover:text-[#D6B57A] uppercase tracking-[0.15em] transition-colors mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Sanctuary
        </a>
        <p class="text-[#D6B57A] text-sm font-semibold uppercase tracking-[0.15em] mb-2">Step 1 of 5</p>
        <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-1">New Memorial</h1>
        <p class="text-[#B8C0CC]">Take a deep breath. Let's begin the journey of preserving their essence.</p>
    </div>

    <div class="card-premium">
        <!-- Step Progress -->
        <div class="flex items-center justify-between mb-12 px-4">
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-500 {{ $step === 1 ? 'bg-[#D6B57A] text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.4)]' : 'bg-white/5 text-white/30 border border-white/10' }}">
                    {{ $step }}
                </div>
                @if(!$loop->last)
                <div class="w-12 h-px bg-white/10 mx-2"></div>
                @endif
            </div>
            @endforeach
        </div>

        <div class="text-center mb-10">
            <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-3">Honoring their name</h1>
            <p class="text-[#B8C0CC]">Start by telling us about the beautiful soul you'd like to remember.</p>
        </div>

        <form wire:submit="submit" class="space-y-8">
            <div class="space-y-6">
                <div class="form-group">
                    <label class="label-premium">Their Full Name</label>
                    <input type="text" wire:model="name" class="input-premium" placeholder="e.g. Sarah Johnson" required>
                    @error('name') <span class="text-xs text-[#EF4444] mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="label-premium">Your Relationship</label>
                    <div class="relative">
                        <select wire:model="relationship" class="input-premium appearance-none cursor-pointer" required>
                            <option value="">Select your connection...</option>
                            <option value="child">My child</option>
                            <option value="parent">My parent</option>
                            <option value="spouse">My spouse / partner</option>
                            <option value="sibling">My sibling</option>
                            <option value="grandparent">My grandparent</option>
                            <option value="friend">My friend</option>
                        </select>
                        <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-white/20">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    @error('relationship') <span class="text-xs text-[#EF4444] mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="form-group">
                        <label class="label-premium">Date of Birth</label>
                        <input type="date" wire:model="dateOfBirth" class="input-premium" max="{{ date('Y-m-d') }}">
                    </div>
                    <div class="form-group">
                        <label class="label-premium">Date of Passing</label>
                        <input type="date" wire:model="dateOfDeath" class="input-premium" max="{{ date('Y-m-d') }}">
                    </div>
                </div>

                <div class="pt-6 border-t border-white/5">
                    <label class="label-premium mb-4">A visual remembrance</label>
                    <div class="flex items-center gap-6" x-data="{ preview: null }">
                        <div class="relative group">
                            <div class="w-24 h-24 rounded-2xl bg-white/5 border-2 border-dashed border-white/10 flex items-center justify-center overflow-hidden transition-all group-hover:border-[#D6B57A]/50">
                                <template x-if="preview">
                                    <img :src="preview" class="w-full h-full object-cover" alt="Preview">
                                </template>
                                <template x-if="!preview">
                                    <svg class="w-8 h-8 text-white/10 group-hover:text-[#D6B57A]/50 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </template>
                            </div>
                            <input type="file" wire:model="profilePhoto" accept="image/*" @change="preview = URL.createObjectURL($event.target.files[0])" class="absolute inset-0 opacity-0 cursor-pointer">
                        </div>
                        <div class="flex-1">
                            <p class="text-sm text-[#F8F5F2] font-medium mb-1">Choose a profile photo</p>
                            <p class="text-xs text-[#B8C0CC]">A clear photo will help create a stronger emotional presence in chats.</p>
                        </div>
                    </div>
                    @error('profilePhoto') <span class="text-xs text-[#EF4444] mt-2 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex items-center justify-between pt-10">
                <a href="{{ route('dashboard') }}" class="text-xs font-bold text-white/30 hover:text-white uppercase tracking-[0.2em] transition-colors">
                    Cancel journey
                </a>
                <button type="submit" class="btn-pill btn-gold" wire:loading.attr="disabled">
                    <span wire:loading.remove>Save & Continue</span>
                    <span wire:loading class="flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Preserving...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

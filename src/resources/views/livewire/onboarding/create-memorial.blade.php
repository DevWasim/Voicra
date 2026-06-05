<div class="max-w-2xl mx-auto fade-enter relative">
    <!-- Ambient Background Glow -->
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[120%] h-[120%] bg-gradient-to-br from-[#f5a623]/5 via-[#f5a623]/[0.02] to-transparent rounded-full blur-[100px] pointer-events-none -z-10"></div>

    <!-- Page Header -->
    <div class="mb-10 relative z-10">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-white/40 hover:text-[#f5a623] uppercase tracking-[0.2em] transition-all duration-300 mb-8 group">
            <span class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center group-hover:bg-[#f5a623]/10 group-hover:border-[#f5a623]/30 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 19l-7-7 7-7"/></svg>
            </span>
            Back to Sanctuary
        </a>
        <div class="flex items-center gap-4 mb-4">
            <span class="px-3 py-1 rounded-full bg-[#f5a623]/10 border border-[#f5a623]/20 text-[#f5a623] text-[10px] font-bold uppercase tracking-widest shadow-[0_0_15px_rgba(245,166,35,0.15)]">Step 1 of 5</span>
            <div class="h-px flex-1 bg-gradient-to-r from-[#f5a623]/30 to-transparent"></div>
        </div>
        <h1 class="text-4xl md:text-5xl font-display font-bold text-[#f0f4ff] mb-3 tracking-tight">New Memorial</h1>
        <p class="text-[#8899bb] text-lg font-serif italic">Take a deep breath. Let's begin the gentle journey of preserving their essence.</p>
    </div>

    <div class="card-premium relative z-10 overflow-hidden group/card shadow-[0_30px_80px_-20px_rgba(0,0,0,0.8)] border-white/10 hover:border-white/20 transition-all duration-700">
        <!-- Card Highlight -->
        <div class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-[#f5a623]/40 to-transparent opacity-0 group-hover/card:opacity-100 transition-opacity duration-700"></div>

        <!-- Step Progress Tracker -->
        <div class="flex items-center justify-between mb-12 px-2 relative">
            <!-- Progress Line -->
            <div class="absolute top-1/2 left-0 right-0 h-px bg-white/5 -z-10 -translate-y-1/2"></div>
            
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="relative flex flex-col items-center gap-2 group">
                <div class="w-12 h-12 rounded-full flex items-center justify-center text-sm font-bold transition-all duration-500 
                    {{ $step === 1 ? 'bg-gradient-to-br from-[#f5a623] to-[#fbbf24] text-[#080c18] shadow-[0_0_20px_rgba(245,166,35,0.4)] scale-110' : 'bg-[#080c18] text-white/30 border border-white/10 group-hover:border-white/30' }}">
                    {{ $step }}
                </div>
            </div>
            @endforeach
        </div>

        <div class="text-center mb-10">
            <div class="w-16 h-16 rounded-full bg-[#f5a623]/5 border border-[#f5a623]/20 flex items-center justify-center mx-auto mb-6 shadow-[0_0_30px_rgba(245,166,35,0.1)]">
                <svg class="w-6 h-6 text-[#f5a623]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <h2 class="text-2xl font-display font-bold text-[#f0f4ff] mb-2">Honoring Their Identity</h2>
            <p class="text-[#8899bb] text-sm">Start by telling us about the beautiful soul you'd like to remember.</p>
        </div>

        <form wire:submit="submit" class="space-y-8">
            <div class="space-y-6">
                <div class="form-group group">
                    <label class="label-premium flex items-center gap-2">
                        Their Full Name <span class="text-[#f87171]">*</span>
                    </label>
                    <input type="text" wire:model="name" class="input-premium group-hover:border-white/20 transition-all" placeholder="e.g. Sarah Johnson" required>
                    @error('name') <span class="text-xs text-[#f87171] mt-2 flex items-center gap-1"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                </div>

                <div class="form-group group">
                    <label class="label-premium flex items-center gap-2">
                        Your Relationship <span class="text-[#f87171]">*</span>
                    </label>
                    <div class="relative">
                        <select wire:model="relationship" class="input-premium appearance-none cursor-pointer group-hover:border-white/20 transition-all text-[#f0f4ff]" required>
                            <option value="" class="bg-[#0f1628]">Select your connection...</option>
                            <option value="child" class="bg-[#0f1628]">My child</option>
                            <option value="parent" class="bg-[#0f1628]">My parent</option>
                            <option value="spouse" class="bg-[#0f1628]">My spouse / partner</option>
                            <option value="sibling" class="bg-[#0f1628]">My sibling</option>
                            <option value="grandparent" class="bg-[#0f1628]">My grandparent</option>
                            <option value="friend" class="bg-[#0f1628]">My friend</option>
                        </select>
                        <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-[#f5a623]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    @error('relationship') <span class="text-xs text-[#f87171] mt-2 flex items-center gap-1"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="form-group group">
                        <label class="label-premium">Date of Birth</label>
                        <input type="date" wire:model="dateOfBirth" class="input-premium group-hover:border-white/20 transition-all text-[#f0f4ff] [color-scheme:dark]" max="{{ date('Y-m-d') }}">
                    </div>
                    <div class="form-group group">
                        <label class="label-premium">Date of Passing</label>
                        <input type="date" wire:model="dateOfDeath" class="input-premium group-hover:border-white/20 transition-all text-[#f0f4ff] [color-scheme:dark]" max="{{ date('Y-m-d') }}">
                    </div>
                </div>

                <div class="form-group group">
                    <label class="label-premium flex items-center justify-between">
                        <span class="flex items-center gap-2">Response Tone <span class="text-[#f87171]">*</span></span>
                        @if(Auth::user()->isMemoryPlan())
                            <span class="text-[10px] uppercase tracking-widest text-[#f5a623] font-bold px-2 py-1 bg-[#f5a623]/10 rounded-full flex items-center gap-1"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg> Premium</span>
                        @endif
                    </label>
                    <div class="relative">
                        <select wire:model="responseStyle" class="input-premium appearance-none cursor-pointer group-hover:border-white/20 transition-all text-[#f0f4ff] disabled:opacity-50 disabled:cursor-not-allowed" required @if(Auth::user()->isMemoryPlan()) disabled @endif>
                            <option value="natural" class="bg-[#0f1628]">Natural (Conversational)</option>
                            <option value="short" class="bg-[#0f1628]">Brief & Direct (1-2 sentences)</option>
                            <option value="detailed" class="bg-[#0f1628]">Detailed & Descriptive (Stories & elaboration)</option>
                        </select>
                        <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-[#f5a623]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    @if(Auth::user()->isMemoryPlan())
                        <p class="text-xs text-[#8899bb] mt-2 italic">Upgrade to a premium plan to customize how the memorial responds.</p>
                    @endif
                    @error('responseStyle') <span class="text-xs text-[#f87171] mt-2 flex items-center gap-1"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                </div>

                <div class="pt-8 mt-4 border-t border-white/5">
                    <label class="label-premium mb-4">A Visual Remembrance</label>
                    <div class="upload-zone relative flex flex-col md:flex-row items-center gap-8 group/upload hover:shadow-[inset_0_0_30px_rgba(245,166,35,0.05)] border-white/10 hover:border-[#f5a623]/40" x-data="{ preview: null, isDragging: false }" @dragover.prevent="isDragging = true" @dragleave.prevent="isDragging = false" @drop.prevent="isDragging = false; preview = URL.createObjectURL($event.dataTransfer.files[0]); $refs.fileInput.files = $event.dataTransfer.files; $refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));" :class="{'border-[#f5a623] bg-[#f5a623]/5': isDragging}">
                        
                        <div class="relative">
                            <div class="w-32 h-32 rounded-full bg-black/40 border border-white/10 flex items-center justify-center overflow-hidden shadow-2xl transition-all duration-500 group-hover/upload:border-[#f5a623]/50 group-hover/upload:shadow-[0_0_30px_rgba(245,166,35,0.2)] relative z-10" :class="{'scale-105 border-[#f5a623]': isDragging}">
                                <template x-if="preview">
                                    <img :src="preview" class="w-full h-full object-cover" alt="Preview">
                                </template>
                                <template x-if="!preview">
                                    <div class="flex flex-col items-center justify-center text-center p-4">
                                        <svg class="w-8 h-8 text-[#f5a623]/40 mb-2 group-hover/upload:text-[#f5a623] transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                </template>
                            </div>
                            
                            <!-- Upload Button Badge -->
                            <div class="absolute bottom-0 right-0 w-10 h-10 bg-[#0f1628] border border-white/10 rounded-full flex items-center justify-center text-white/50 group-hover/upload:text-[#f5a623] group-hover/upload:border-[#f5a623]/30 z-20 shadow-lg pointer-events-none transition-colors duration-300">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            </div>
                        </div>

                        <div class="flex-1 text-center md:text-left">
                            <p class="text-base text-[#f0f4ff] font-semibold mb-2">Choose a profile photo</p>
                            <p class="text-sm text-[#8899bb] leading-relaxed mb-4">A clear, forward-facing photo will help create a stronger emotional presence in chats. Drag & drop or click to browse.</p>
                            <span class="text-[10px] uppercase tracking-widest text-white/30 font-bold px-3 py-1 bg-black/20 rounded-full">JPG, PNG, WEBP max 5MB</span>
                        </div>
                        
                        <input type="file" wire:model="profilePhoto" x-ref="fileInput" accept="image/*" @change="if($event.target.files.length) preview = URL.createObjectURL($event.target.files[0])" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-30" aria-label="Upload profile photo">
                    </div>
                    @error('profilePhoto') <span class="text-xs text-[#f87171] mt-3 flex items-center justify-center md:justify-start gap-1"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex flex-col-reverse md:flex-row items-center justify-between gap-6 pt-10 border-t border-white/5">
                <a href="{{ route('dashboard') }}" class="text-[11px] font-bold text-white/30 hover:text-white uppercase tracking-[0.2em] transition-colors py-2">
                    Cancel Journey
                </a>
                <button type="submit" class="btn-pill btn-gold w-full md:w-auto shadow-[0_10px_30px_rgba(245,166,35,0.3)] hover:shadow-[0_15px_40px_rgba(245,166,35,0.5)]" wire:loading.attr="disabled">
                    <span wire:loading.remove class="flex items-center gap-2">
                        Continue to Ethics
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                    <span wire:loading class="flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Preserving...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

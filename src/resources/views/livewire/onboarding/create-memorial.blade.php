<div class="min-h-screen relative overflow-x-hidden">

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- EMBEDDED STYLES — self-contained design system             --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <style>
        .memorial-page {
            --accent: #6ee7b7;
            --accent-bright: #34d399;
            --accent-2: #22d3ee;
            --surface: rgba(255,255,255, 0.03);
            --surface-hover: rgba(255,255,255, 0.06);
            --border: rgba(255,255,255, 0.07);
            --border-hover: rgba(255,255,255, 0.15);
            --text-primary: #f0f4ff;
            --text-secondary: rgba(255,255,255, 0.55);
            --text-muted: rgba(255,255,255, 0.3);
            --radius: 16px;
            --radius-sm: 12px;
            --radius-full: 9999px;
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
        }

        @keyframes float-slow {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(40px, -30px) scale(1.03); }
            50% { transform: translate(-20px, 20px) scale(0.97); }
            75% { transform: translate(30px, 10px) scale(1.02); }
        }
        .ambient-orb {
            position: fixed; border-radius: 50%; filter: blur(140px);
            pointer-events: none; z-index: 0; animation: float-slow 25s infinite ease-in-out;
        }

        .form-section {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 28px;
            transition: border-color 0.4s ease, box-shadow 0.4s ease;
        }
        .form-section:hover { border-color: var(--border-hover); }
        @media (min-width: 768px) { .form-section { padding: 36px; } }

        .section-label {
            display: flex; align-items: center; gap: 10px;
            font-size: 11px; font-weight: 700; letter-spacing: 0.15em;
            text-transform: uppercase; color: var(--text-muted); margin-bottom: 20px;
        }
        .section-label .label-icon {
            width: 28px; height: 28px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }

        .input-elegant {
            width: 100%; background: rgba(0,0,0, 0.15);
            border: 1px solid var(--border); border-radius: var(--radius-sm);
            padding: 14px 16px; font-size: 14px; color: var(--text-primary);
            outline: none; transition: border-color 0.3s ease, box-shadow 0.3s ease;
            color-scheme: dark;
        }
        .input-elegant::placeholder { color: var(--text-muted); }
        .input-elegant:focus {
            border-color: rgba(110, 231, 183, 0.4);
            box-shadow: 0 0 0 3px rgba(110, 231, 183, 0.08);
        }

        .name-input {
            width: 100%; background: transparent; border: none; color: var(--text-primary);
            font-family: 'Cormorant Garamond', serif; font-size: 32px; font-weight: 500;
            font-style: italic; text-align: center; padding: 12px 0; outline: none; letter-spacing: 0.01em;
        }
        .name-input::placeholder { color: rgba(255,255,255, 0.08); font-style: italic; }
        @media (min-width: 768px) { .name-input { font-size: 44px; } }

        .photo-ring {
            width: 120px; height: 120px; border-radius: 50%;
            border: 2px dashed rgba(255,255,255, 0.1);
            display: flex; align-items: center; justify-content: center;
            position: relative; overflow: hidden; cursor: pointer;
            transition: border-color 0.4s ease, transform 0.4s ease;
        }
        .photo-ring:hover { border-color: rgba(110, 231, 183, 0.3); transform: scale(1.03); }
        .photo-ring.has-image { border: 3px solid rgba(110, 231, 183, 0.3); }

        .pill-btn {
            padding: 10px 20px; border-radius: var(--radius-full);
            border: 1px solid var(--border); background: var(--surface);
            color: var(--text-secondary); font-size: 13px; font-weight: 600;
            cursor: pointer; transition: all 0.25s ease;
            display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
        }
        .pill-btn:hover { border-color: var(--border-hover); background: var(--surface-hover); color: var(--text-primary); }
        .pill-btn.active {
            background: rgba(110, 231, 183, 0.1); border-color: rgba(110, 231, 183, 0.35);
            color: var(--accent); box-shadow: 0 0 16px rgba(110, 231, 183, 0.12);
        }

        .toggle-track {
            width: 44px; height: 24px; border-radius: 12px; position: relative;
            cursor: pointer; transition: background 0.3s ease; flex-shrink: 0; border: none;
        }
        .toggle-track .toggle-thumb {
            width: 18px; height: 18px; border-radius: 50%; background: white;
            position: absolute; top: 3px; box-shadow: 0 2px 6px rgba(0,0,0,0.3);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .presence-card {
            display: flex; align-items: center; gap: 16px; padding: 16px 20px;
            border-radius: var(--radius-sm); border: 1px solid var(--border);
            background: var(--surface); cursor: pointer; transition: all 0.3s ease; position: relative;
        }
        .presence-card:hover { background: var(--surface-hover); border-color: var(--border-hover); }
        .presence-card .card-icon {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .presence-card .radio-dot {
            width: 18px; height: 18px; border-radius: 50%;
            border: 2px solid rgba(255,255,255, 0.15); flex-shrink: 0;
            transition: all 0.3s ease; display: flex; align-items: center; justify-content: center;
        }
        .presence-card .radio-dot::after {
            content: ''; width: 8px; height: 8px; border-radius: 50%;
            background: transparent; transition: background 0.3s ease;
        }

        .cta-pill {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 16px 36px; border-radius: var(--radius-full);
            font-size: 14px; font-weight: 600; letter-spacing: 0.02em; color: #0D0D1A;
            background: linear-gradient(135deg, #6ee7b7, #34d399, #22d3ee);
            background-size: 200% 200%; border: none; cursor: pointer;
            transition: all 0.4s ease; box-shadow: 0 8px 32px rgba(52, 211, 153, 0.25);
            position: relative; overflow: hidden;
        }
        .cta-pill:hover { transform: translateY(-2px); box-shadow: 0 12px 40px rgba(52, 211, 153, 0.35); background-position: 100% 0; }
        .cta-pill:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }

        .ghost-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 16px 28px; border-radius: var(--radius-full);
            font-size: 14px; font-weight: 600; color: var(--text-secondary);
            background: transparent; border: 1px solid var(--border); cursor: pointer;
            transition: all 0.25s ease;
        }
        .ghost-pill:hover { color: var(--text-primary); border-color: var(--border-hover); background: var(--surface-hover); }

        .field-error {
            display: flex; align-items: center; gap: 5px; font-size: 12px;
            color: #f87171; margin-top: 8px; font-weight: 500;
        }

        .more-dropdown {
            position: absolute; top: calc(100% + 8px); left: 0; width: 200px;
            background: #111827; border: 1px solid rgba(255,255,255,0.1);
            border-radius: var(--radius-sm); box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            z-index: 60; overflow: hidden; padding: 4px;
        }
        .more-dropdown button {
            width: 100%; text-align: left; padding: 10px 14px; font-size: 13px;
            color: var(--text-secondary); background: transparent; border: none;
            border-radius: 8px; cursor: pointer; transition: all 0.15s ease;
        }
        .more-dropdown button:hover { background: rgba(255,255,255, 0.05); color: var(--text-primary); }
        .more-dropdown button.selected { background: rgba(110, 231, 183, 0.1); color: var(--accent); font-weight: 600; }

        /* ── Wizard ── */
        .step-dot {
            display: flex; align-items: center; gap: 10px;
        }
        .step-bubble {
            width: 30px; height: 30px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700; flex-shrink: 0;
            border: 1px solid var(--border); color: var(--text-muted);
            background: var(--surface); transition: all 0.35s ease;
        }
        .step-bubble.is-active {
            color: #0D0D1A; border-color: transparent;
            background: linear-gradient(135deg, #6ee7b7, #34d399);
            box-shadow: 0 0 18px rgba(52,211,153,0.35);
        }
        .step-bubble.is-done {
            color: var(--accent); border-color: rgba(110,231,183,0.35);
            background: rgba(110,231,183,0.1);
        }
        .step-bar {
            height: 2px; flex: 1; border-radius: 2px; background: var(--border);
            position: relative; overflow: hidden;
        }
        .step-bar > span {
            position: absolute; inset: 0; transform-origin: left;
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
            transition: transform 0.5s ease;
        }

        /* ── Live preview card ── */
        .preview-card {
            border-radius: 20px; border: 1px solid var(--border);
            background: linear-gradient(160deg, rgba(255,255,255,0.04), rgba(255,255,255,0.01));
            padding: 24px; position: relative; overflow: hidden;
        }
        .preview-avatar {
            width: 64px; height: 64px; border-radius: 50%; overflow: hidden;
            border: 1px solid rgba(255,255,255,0.12);
            display: flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,0.04);
            font-family: 'Cormorant Garamond', serif; font-size: 26px; color: var(--accent);
        }
    </style>

    {{-- AMBIENT BACKGROUND --}}
    <div class="ambient-orb" style="width:500px;height:500px;background:rgba(52,211,153,0.12);top:-5%;left:-8%;"></div>
    <div class="ambient-orb" style="width:400px;height:400px;background:rgba(34,211,238,0.08);bottom:10%;right:-5%;animation-delay:-7s;"></div>
    <div class="ambient-orb" style="width:350px;height:350px;background:rgba(99,102,241,0.07);top:45%;left:25%;animation-delay:-14s;"></div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MAIN — Alpine wizard wrapping the same Livewire bindings   --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div
        class="memorial-page relative z-10 flex flex-col items-center px-4 sm:px-6 py-10 md:py-14"
        x-data="{
            step: 1,
            total: 3,
            preview: null,
            isAlive: @entangle('isAlive'),
            get hasName() { return ($wire.name || '').trim().length > 0; },
            get hasRelationship() { return ($wire.relationship || '').length > 0; },
            get canAdvance() {
                if (this.step === 1) return this.hasName && this.hasRelationship;
                return true;
            },
            next() { if (this.canAdvance && this.step < this.total) this.step++; window.scrollTo({top:0,behavior:'smooth'}); },
            back() { if (this.step > 1) this.step--; window.scrollTo({top:0,behavior:'smooth'}); },
        }"
    >
        {{-- Top bar --}}
        <div class="w-full max-w-xl mb-8 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-white/25 hover:text-white/70 transition-colors group">
                <svg class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span class="text-xs font-medium uppercase tracking-widest hidden sm:inline">Back to sanctuary</span>
            </a>
            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/20">Create Memorial</span>
        </div>

        <x-onboarding.steps :current="1" />

        {{-- ── Headline ── --}}
        <div class="text-center mb-10 max-w-xl">
            <h1 class="text-3xl md:text-[42px] leading-tight font-light tracking-tight text-white/90" style="font-family: 'Cormorant Garamond', serif;">
                Honor someone you love
            </h1>
            <p class="mt-3 text-sm text-white/35 max-w-sm mx-auto leading-relaxed">
                A few gentle steps to preserve their voice, stories, and essence — forever.
            </p>
        </div>

        {{-- Stepper --}}
        <div class="w-full max-w-xl mb-8">
            <div class="flex items-center gap-3">
                <div class="step-dot">
                    <div class="step-bubble" :class="step > 1 ? 'is-done' : (step === 1 ? 'is-active' : '')">
                        <template x-if="step > 1"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></template>
                        <span x-show="step <= 1">1</span>
                    </div>
                </div>
                <div class="step-bar"><span :style="step > 1 ? 'transform: scaleX(1)' : 'transform: scaleX(0)'"></span></div>
                <div class="step-dot">
                    <div class="step-bubble" :class="step > 2 ? 'is-done' : (step === 2 ? 'is-active' : '')">
                        <template x-if="step > 2"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></template>
                        <span x-show="step <= 2">2</span>
                    </div>
                </div>
                <div class="step-bar"><span :style="step > 2 ? 'transform: scaleX(1)' : 'transform: scaleX(0)'"></span></div>
                <div class="step-dot">
                    <div class="step-bubble" :class="step === 3 ? 'is-active' : ''"><span>3</span></div>
                </div>
            </div>
            <div class="flex items-center justify-between mt-2 px-0.5">
                <span class="text-[10px] font-bold uppercase tracking-widest" :class="step === 1 ? 'text-emerald-300' : 'text-white/25'">Who</span>
                <span class="text-[10px] font-bold uppercase tracking-widest" :class="step === 2 ? 'text-emerald-300' : 'text-white/25'">Story</span>
                <span class="text-[10px] font-bold uppercase tracking-widest" :class="step === 3 ? 'text-emerald-300' : 'text-white/25'">Review</span>
            </div>
        </div>

        {{-- Global Errors --}}
        @if ($errors->any())
            <div class="w-full max-w-xl mb-6 p-4 rounded-xl bg-red-500/8 border border-red-500/15 backdrop-blur-sm">
                @foreach ($errors->all() as $error)
                    <div class="field-error">
                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        {{ $error }}
                    </div>
                @endforeach
            </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- FORM                                                       --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <form wire:submit="submit" class="w-full max-w-xl flex flex-col gap-5">

            {{-- ══════════════ STEP 1 — WHO ══════════════ --}}
            <div x-show="step === 1" x-transition.opacity.duration.300ms class="flex flex-col gap-5">

                {{-- Photo + Name --}}
                <div class="form-section flex flex-col items-center text-center">
                    <div class="mb-6" x-data="{ dragging: false }">
                        <label class="photo-ring group" :class="preview ? 'has-image' : ''"
                               @dragover.prevent="dragging = true"
                               @dragleave.prevent="dragging = false"
                               @drop.prevent="dragging = false; const f=$event.dataTransfer.files[0]; if(f){preview=URL.createObjectURL(f); $refs.photoInput.files=$event.dataTransfer.files; $refs.photoInput.dispatchEvent(new Event('change',{bubbles:true}));}"
                               :style="dragging ? 'border-color: rgba(110,231,183,0.5); transform: scale(1.05)' : ''">
                            <input type="file" wire:model="profilePhoto" x-ref="photoInput" accept="image/*"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                   @change="if($event.target.files.length) preview = URL.createObjectURL($event.target.files[0])">
                            <template x-if="!preview">
                                <div class="flex flex-col items-center gap-1">
                                    <svg class="w-6 h-6 text-white/15 group-hover:text-white/30 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span class="text-[9px] font-bold uppercase tracking-widest text-white/20 group-hover:text-white/40 transition-colors">Add photo</span>
                                </div>
                            </template>
                            <template x-if="preview">
                                <img :src="preview" class="absolute inset-0 w-full h-full object-cover rounded-full">
                            </template>
                        </label>
                        <p class="text-[11px] text-white/25 mt-3">Optional — drag &amp; drop or tap to upload</p>
                        <div wire:loading wire:target="profilePhoto" class="text-[11px] text-emerald-300/70 mt-1">Uploading…</div>
                    </div>

                    <div class="w-full relative">
                        <input type="text" wire:model.live="name" class="name-input" placeholder="Their name" autocomplete="off">
                    </div>
                    @error('name') <span class="field-error mt-2"><svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                </div>

                {{-- Connection --}}
                <div class="form-section" x-data="{ showMore: false, moreLabel: 'More' }"
                     x-init="
                        const ext = @js(array_keys($extendedRelationships));
                        if (ext.includes($wire.relationship)) { moreLabel = @js($extendedRelationships)[$wire.relationship] || 'More'; }
                     ">
                    <div class="section-label">
                        <div class="label-icon" style="background: rgba(110,231,183,0.08);">
                            <svg class="w-3.5 h-3.5" style="color: var(--accent);" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        Your Connection <span class="text-red-400 ml-0.5">*</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['child' => '👶 Child', 'parent' => '👨‍👩‍👧 Parent', 'partner' => '💕 Partner', 'sibling' => '👫 Sibling', 'friend' => '🤝 Friend', 'grandparent' => '👴 Grandparent'] as $val => $label)
                            <button type="button"
                                wire:click="$set('relationship','{{ $val }}')"
                                @click="showMore = false; moreLabel = 'More'"
                                class="pill-btn {{ $relationship === $val ? 'active' : '' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                        <div class="relative">
                            <button type="button" @click="showMore = !showMore"
                                class="pill-btn {{ in_array($relationship, array_keys($extendedRelationships)) ? 'active' : '' }}">
                                <span x-text="moreLabel">More</span>
                                <svg class="w-3 h-3 transition-transform" :class="showMore ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="showMore" @click.outside="showMore = false"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 -translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="more-dropdown" style="display:none;">
                                @foreach($extendedRelationships as $val => $label)
                                    <button type="button"
                                        wire:click="$set('relationship','{{ $val }}')"
                                        @click="showMore = false; moreLabel = '{{ $label }}'"
                                        class="{{ $relationship === $val ? 'selected' : '' }}">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @error('relationship') <span class="field-error"><svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- ══════════════ STEP 2 — STORY ══════════════ --}}
            <div x-show="step === 2" x-transition.opacity.duration.300ms class="flex flex-col gap-5">

                {{-- Timeline --}}
                <div class="form-section">
                    <div class="section-label">
                        <div class="label-icon" style="background: rgba(34,211,238,0.08);">
                            <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        The Timeline
                    </div>

                    <div class="flex items-center justify-between p-4 rounded-xl border border-white/7 bg-white/[0.02] mb-5 cursor-pointer"
                         @click="isAlive = !isAlive">
                        <div>
                            <p class="text-[13px] font-semibold text-white/90">Still with us</p>
                            <p class="text-[11px] text-white/30 mt-0.5">Toggle if this person is still living</p>
                        </div>
                        <button type="button" @click.stop="isAlive = !isAlive"
                            :class="isAlive ? 'bg-emerald-400' : 'bg-white/10'"
                            class="toggle-track" :aria-checked="isAlive.toString()" role="switch">
                            <span class="toggle-thumb" :style="isAlive ? 'transform: translateX(22px)' : 'transform: translateX(3px)'"></span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-widest text-white/35 mb-2">
                                <svg class="w-3 h-3 text-cyan-400/60" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m8.66-9h-1M4.34 12h-1m15.07-6.07l-.7.7M6.34 17.66l-.7.7m12.02 0l-.7-.7M6.34 6.34l-.7-.7"/></svg>
                                Born
                            </label>
                            <input type="date" wire:model="dateOfBirth" max="{{ now()->subYear()->format('Y-m-d') }}" min="1900-01-01" class="input-elegant">
                            @error('dateOfBirth') <span class="field-error"><svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                        </div>
                        <div :class="isAlive ? 'opacity-30 pointer-events-none' : ''">
                            <label class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-widest text-white/35 mb-2">
                                <svg class="w-3 h-3 text-rose-400/60" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                Passed
                                <span x-show="isAlive" class="ml-1 text-[9px] px-1.5 py-0.5 rounded-full bg-cyan-400/10 text-cyan-400 font-bold">Locked</span>
                            </label>
                            <input type="date" wire:model="dateOfDeath" max="{{ now()->format('Y-m-d') }}" min="{{ $dateOfBirth ?? '1900-01-01' }}" :disabled="isAlive" class="input-elegant disabled:opacity-30 disabled:cursor-not-allowed">
                            @error('dateOfDeath') <span class="field-error"><svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                {{-- Conversational Presence --}}
                <div class="form-section">
                    <div class="section-label">
                        <div class="label-icon" style="background: rgba(99,102,241,0.08);">
                            <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        </div>
                        Conversational Presence
                    </div>
                    <p class="text-xs text-white/30 -mt-3 mb-5 ml-10">Choose how your memorial speaks. This shapes every response.</p>

                    <div class="flex flex-col gap-3">
                        <label class="block {{ !Auth::user()->isPremium() ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                            <input type="radio" name="responseStyle" wire:model="responseStyle" value="short" class="sr-only peer" @if(!Auth::user()->isPremium()) disabled @endif>
                            <div class="presence-card peer-checked:!border-purple-400/40 peer-checked:!bg-purple-500/8 peer-checked:!shadow-[0_0_24px_rgba(168,85,247,0.1)]">
                                <div class="card-icon" style="background: linear-gradient(135deg, rgba(168,85,247,0.15), rgba(139,92,246,0.05)); border: 1px solid rgba(168,85,247,0.15);">
                                    <svg class="w-4 h-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[13px] font-bold text-white/90">Brief &amp; Direct</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-purple-400/10 text-purple-400 border border-purple-400/20">Premium</span>
                                    </div>
                                    <p class="text-[11px] text-white/35 mt-0.5 truncate">Concise, focused replies — 1 to 2 sentences</p>
                                </div>
                                <div class="radio-dot peer-checked:!border-purple-400 peer-checked:[&::after]:!bg-purple-400"></div>
                            </div>
                        </label>

                        <label class="block cursor-pointer">
                            <input type="radio" name="responseStyle" wire:model="responseStyle" value="natural" class="sr-only peer">
                            <div class="presence-card peer-checked:!border-cyan-400/40 peer-checked:!bg-cyan-500/8 peer-checked:!shadow-[0_0_24px_rgba(34,211,238,0.1)]">
                                <div class="card-icon" style="background: linear-gradient(135deg, rgba(34,211,238,0.15), rgba(6,182,212,0.05)); border: 1px solid rgba(34,211,238,0.15);">
                                    <svg class="w-4 h-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[13px] font-bold text-white/90">Warm &amp; Natural</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-cyan-400/10 text-cyan-400 border border-cyan-400/20">Free</span>
                                    </div>
                                    <p class="text-[11px] text-white/35 mt-0.5 truncate">Balanced, human-like conversation — feels just like them</p>
                                </div>
                                <div class="radio-dot peer-checked:!border-cyan-400 peer-checked:[&::after]:!bg-cyan-400"></div>
                            </div>
                        </label>

                        <label class="block {{ !Auth::user()->isPremium() ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                            <input type="radio" name="responseStyle" wire:model="responseStyle" value="detailed" class="sr-only peer" @if(!Auth::user()->isPremium()) disabled @endif>
                            <div class="presence-card peer-checked:!border-amber-400/40 peer-checked:!bg-amber-500/8 peer-checked:!shadow-[0_0_24px_rgba(245,158,11,0.1)]">
                                <div class="card-icon" style="background: linear-gradient(135deg, rgba(245,158,11,0.15), rgba(251,191,36,0.05)); border: 1px solid rgba(245,158,11,0.15);">
                                    <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[13px] font-bold text-white/90">Deep &amp; Detailed</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-amber-400/10 text-amber-400 border border-amber-400/20">Premium</span>
                                    </div>
                                    <p class="text-[11px] text-white/35 mt-0.5 truncate">Rich stories, memories, and elaborate answers</p>
                                </div>
                                <div class="radio-dot peer-checked:!border-amber-400 peer-checked:[&::after]:!bg-amber-400"></div>
                            </div>
                        </label>
                    </div>
                    @if(!Auth::user()->isPremium())
                        <p class="mt-3 text-[11px] text-white/30">Free memorials speak in the warm, natural voice. Upgrade anytime to unlock other styles.</p>
                    @endif
                    @error('responseStyle') <span class="field-error"><svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- ══════════════ STEP 3 — REVIEW (live preview) ══════════════ --}}
            <div x-show="step === 3" x-transition.opacity.duration.300ms class="flex flex-col gap-5">
                <div class="form-section">
                    <div class="section-label">
                        <div class="label-icon" style="background: rgba(110,231,183,0.08);">
                            <svg class="w-3.5 h-3.5" style="color: var(--accent);" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        A final look
                    </div>

                    {{-- Live preview card --}}
                    <div class="preview-card">
                        <div class="flex items-center gap-4">
                            <div class="preview-avatar">
                                <template x-if="preview"><img :src="preview" class="w-full h-full object-cover"></template>
                                <template x-if="!preview"><span x-text="($wire.name || '?').trim().charAt(0).toUpperCase() || '?'"></span></template>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xl text-white/90 truncate" style="font-family:'Cormorant Garamond',serif;" x-text="($wire.name || 'Their name')"></p>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/35 mt-1" x-text="($wire.relationship || 'connection')"></p>
                            </div>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-3 text-xs">
                            <div class="rounded-lg border border-white/7 bg-white/[0.02] px-3 py-2">
                                <span class="block text-[9px] uppercase tracking-widest text-white/30">Status</span>
                                <span class="text-white/80" x-text="isAlive ? 'Still with us' : 'In loving memory'"></span>
                            </div>
                            <div class="rounded-lg border border-white/7 bg-white/[0.02] px-3 py-2">
                                <span class="block text-[9px] uppercase tracking-widest text-white/30">Voice style</span>
                                <span class="text-white/80 capitalize" x-text="($wire.responseStyle || 'natural')"></span>
                            </div>
                        </div>
                    </div>

                    <p class="mt-5 text-xs text-white/35 leading-relaxed text-center">
                        Next, you'll add their voice and the words that made them <em>them</em>. You can refine everything later.
                    </p>
                </div>
            </div>

            {{-- ══════════════ NAV / CTA ══════════════ --}}
            <div class="flex items-center justify-between gap-3 pt-2 pb-12">
                <button type="button" class="ghost-pill" @click="back()" x-show="step > 1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    Back
                </button>
                <span x-show="step === 1"></span>

                {{-- Next (steps 1-2) --}}
                <button type="button" class="cta-pill" @click="next()" :disabled="!canAdvance" x-show="step < total">
                    Continue
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>

                {{-- Submit (step 3) --}}
                <button type="submit" wire:loading.attr="disabled" class="cta-pill" x-show="step === total">
                    <span wire:loading.remove wire:target="submit" class="flex items-center gap-2">
                        Bring Them To Life
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                    <span wire:loading wire:target="submit" class="flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Creating…
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

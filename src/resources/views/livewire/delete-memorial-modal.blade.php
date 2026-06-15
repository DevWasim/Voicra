<div>
    @if($open)
    <div
        class="fixed inset-0 z-[100] flex items-center justify-center p-4"
        x-data
        x-trap.noscroll="true"
        @keydown.escape.window="$wire.cancel()"
    >
        {{-- Backdrop --}}
        <div
            class="absolute inset-0 bg-black/70 backdrop-blur-sm"
            wire:click="cancel"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
        ></div>

        {{-- Dialog --}}
        <div
            role="dialog" aria-modal="true" aria-labelledby="delete-memorial-title"
            class="relative w-full max-w-md rounded-2xl border border-[#2A2A50] bg-[#12122A]/95 backdrop-blur-2xl shadow-[0_30px_80px_rgba(0,0,0,0.6)] p-7"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        >
            {{-- Icon --}}
            <div class="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-full bg-red-500/10 border border-red-500/20">
                <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>

            <h2 id="delete-memorial-title" class="text-center text-xl font-display font-bold text-white">
                Permanently delete {{ $personaName }}'s memorial?
            </h2>

            {{-- Red-tinted warning surface (semi-transparent red @8%). --}}
            <div class="mt-4 rounded-xl border border-red-500/15 bg-red-500/[0.08] px-4 py-3">
                <p class="text-center text-sm leading-relaxed text-red-100/80">
                    This will remove all conversations, voice data, and memories forever. This cannot be undone.
                </p>
            </div>

            {{-- Inline error (modal stays open). --}}
            @if($error)
            <div class="mt-4 flex items-center gap-2 rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs font-medium text-red-300">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ $error }}
            </div>
            @endif

            {{-- Actions --}}
            <div class="mt-6 flex items-center justify-end gap-3">
                <button
                    type="button"
                    wire:click="cancel"
                    wire:loading.attr="disabled"
                    class="rounded-full px-5 py-2.5 text-sm font-semibold text-white/60 hover:text-white hover:bg-white/5 transition-colors disabled:opacity-40"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    wire:click="delete"
                    wire:loading.attr="disabled"
                    wire:target="delete"
                    class="inline-flex items-center gap-2 rounded-full bg-red-500 px-5 py-2.5 text-sm font-bold text-white shadow-[0_0_24px_rgba(239,68,68,0.35)] hover:bg-red-600 transition-all disabled:cursor-wait disabled:opacity-70"
                >
                    <svg wire:loading wire:target="delete" class="h-4 w-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span wire:loading.remove wire:target="delete">Delete Forever</span>
                    <span wire:loading wire:target="delete">Deleting…</span>
                </button>
            </div>
        </div>
    </div>
    @endif
</div>

@props(['current' => 1])

@php
    $steps = [
        1 => ['label' => 'Details', 'sub' => 'Who they are'],
        2 => ['label' => 'Voice', 'sub' => 'How they sound'],
        3 => ['label' => 'Words', 'sub' => 'Their memories'],
        4 => ['label' => 'Consent', 'sub' => 'Ethics & care'],
        5 => ['label' => 'Build', 'sub' => 'Come to life'],
    ];
    $current = (int) $current;
    $total = count($steps);
    $percent = $total > 1 ? round((($current - 1) / ($total - 1)) * 100) : 0;
@endphp

<nav aria-label="Onboarding progress" class="w-full max-w-2xl mx-auto mb-10 px-2">
    <div class="flex items-center justify-between mb-3">
        <span class="text-[10px] font-bold uppercase tracking-[0.25em] text-white/30">Step {{ $current }} of {{ $total }}</span>
        <span class="text-[10px] font-bold uppercase tracking-[0.25em] text-emerald-300/70">{{ $steps[$current]['label'] ?? '' }}</span>
    </div>

    {{-- Progress rail --}}
    <div class="relative">
        <div class="absolute top-4 left-0 right-0 h-[2px] bg-white/10 rounded-full" aria-hidden="true"></div>
        <div class="absolute top-4 left-0 h-[2px] bg-gradient-to-r from-emerald-400 to-cyan-400 rounded-full transition-all duration-700 ease-out"
             style="width: {{ $percent }}%" aria-hidden="true"></div>

        <ol class="relative flex items-start justify-between">
            @foreach($steps as $num => $step)
                @php
                    $state = $num < $current ? 'complete' : ($num === $current ? 'current' : 'upcoming');
                @endphp
                <li class="flex flex-col items-center text-center flex-1" @if($state === 'current') aria-current="step" @endif>
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold border transition-all duration-500 relative z-10
                        @if($state === 'complete') bg-gradient-to-br from-emerald-400 to-cyan-400 text-[#0D0D1A] border-transparent shadow-[0_0_15px_rgba(52,211,153,0.4)]
                        @elseif($state === 'current') bg-[#080c18] text-emerald-300 border-emerald-400 shadow-[0_0_15px_rgba(52,211,153,0.3)]
                        @else bg-white/5 text-white/30 border-white/10 @endif">
                        @if($state === 'complete')
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        @else
                            {{ $num }}
                        @endif
                    </div>
                    <span class="mt-2 text-[11px] font-semibold tracking-wide hidden sm:block
                        @if($state === 'upcoming') text-white/30 @else text-white/70 @endif">{{ $step['label'] }}</span>
                    <span class="text-[9px] text-white/25 hidden md:block">{{ $step['sub'] }}</span>
                </li>
            @endforeach
        </ol>
    </div>
</nav>

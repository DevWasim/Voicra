{{-- Voicra Sidebar Navigation — Dark Glassmorphic Spatial Style --}}
<aside class="voicra-sidebar w-[280px] flex flex-col h-screen fixed md:relative z-40 transition-transform duration-300 bg-[#12122A]/80 backdrop-blur-2xl border-r border-[#1E1E3A] shadow-[20px_0_60px_rgba(0,0,0,0.5)]" 
       x-show="sidebarOpen" 
       x-transition:enter="transition ease-out duration-300" 
       x-transition:enter-start="-translate-x-full" 
       x-transition:enter-end="translate-x-0" 
       x-transition:leave="transition ease-in duration-200" 
       x-transition:leave-start="translate-x-0" 
       x-transition:leave-end="-translate-x-full" 
       :class="{ 'open': sidebarOpen }" 
       @click.outside.window="if(window.innerWidth < 768) sidebarOpen = false">

    {{-- Glowing Brand Logo --}}
    <a href="{{ route('dashboard') }}" class="flex items-center gap-4 px-8 py-10 group">
        <div class="relative w-8 h-8 flex items-center justify-center">
            <div class="absolute inset-0 bg-[#F59E0B] rounded-full blur-[10px] opacity-40 group-hover:opacity-80 transition-opacity duration-500"></div>
            <svg class="relative w-8 h-8 text-[#F59E0B]" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
            </svg>
        </div>
        <span class="font-display text-2xl font-bold text-white tracking-wide">Voicra</span>
    </a>

    {{-- Navigation --}}
    <nav class="flex-1 px-4 flex flex-col gap-2">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-sm font-medium transition-all relative overflow-hidden group {{ request()->routeIs('dashboard') ? 'text-white' : 'text-[#8899BB] hover:text-white hover:bg-white/5' }}">
            @if(request()->routeIs('dashboard'))
            <div class="absolute inset-0 bg-gradient-to-r from-[#F59E0B]/20 to-transparent"></div>
            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-[#F59E0B] rounded-r-full shadow-[0_0_10px_#F59E0B]"></div>
            @endif
            <svg class="w-5 h-5 relative z-10 transition-transform duration-300 group-hover:scale-110 {{ request()->routeIs('dashboard') ? 'text-[#F59E0B]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
            </svg>
            <span class="relative z-10">Dashboard</span>
        </a>

        <a href="{{ route('dashboard') }}" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-sm font-medium transition-all relative overflow-hidden group {{ request()->routeIs('onboarding.*') ? 'text-white' : 'text-[#8899BB] hover:text-white hover:bg-white/5' }}">
            <svg class="w-5 h-5 relative z-10 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
            </svg>
            <span class="relative z-10">Memorials</span>
        </a>

        <a href="{{ route('conversations.index') }}" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-sm font-medium transition-all relative overflow-hidden group {{ request()->routeIs('conversations.*') ? 'text-white' : 'text-[#8899BB] hover:text-white hover:bg-white/5' }}">
            <svg class="w-5 h-5 relative z-10 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/>
            </svg>
            <span class="relative z-10">Conversations</span>
        </a>

        @unless(auth()->user()?->isPremium())
        <button type="button"
                onclick="Livewire.dispatch('openBillingModal', { slug: 'remembrance', period: 'monthly' })"
                class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-sm font-semibold transition-all relative overflow-hidden group text-[#0D0D1A] bg-gradient-to-r from-[#F59E0B] to-[#D97706] shadow-[0_0_20px_rgba(245,158,11,0.3)] hover:shadow-[0_0_30px_rgba(245,158,11,0.5)] mt-2">
            <svg class="w-5 h-5 relative z-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
            </svg>
            <span class="relative z-10">Upgrade Plan</span>
        </button>
        @endunless

        <div class="my-4 border-t border-[#1E1E3A]/50 mx-4"></div>

        <a href="{{ route('settings.index') }}" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-sm font-medium transition-all relative overflow-hidden group {{ request()->routeIs('settings.*') ? 'text-white' : 'text-[#8899BB] hover:text-white hover:bg-white/5' }}">
            <svg class="w-5 h-5 relative z-10 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span class="relative z-10">Settings</span>
        </a>
    </nav>

    {{-- User Profile Card --}}
    <div class="mt-auto p-6 bg-gradient-to-t from-[#0D0D1A] to-transparent border-t border-[#1E1E3A]">
        <div class="flex items-center gap-3 p-3 rounded-2xl bg-white/5 border border-white/10 hover:border-[#F59E0B]/30 hover:bg-white/10 transition-all cursor-pointer shadow-[0_10px_30px_rgba(0,0,0,0.5)] group">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-[#0D0D1A] flex items-center justify-center font-display text-lg font-bold shadow-[0_0_15px_rgba(245,158,11,0.3)]">
                {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-white truncate">{{ auth()->user()->name ?? 'User' }}</p>
                <p class="text-[10px] uppercase tracking-wider text-[#F59E0B] font-semibold">
                    {{ auth()->user()?->isPremium() ? (ucfirst(auth()->user()->subscription_tier ?? 'Premium') . ' Member') : 'Free Plan' }}
                </p>
            </div>
            <svg class="w-5 h-5 text-[#8899BB] group-hover:text-[#F59E0B] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 12.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 18.75a.75.75 0 110-1.5.75.75 0 010 1.5z"/>
            </svg>
        </div>
    </div>
</aside>

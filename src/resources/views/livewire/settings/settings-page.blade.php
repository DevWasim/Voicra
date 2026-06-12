<div class="min-h-screen bg-[#030712] text-gray-200 p-4 md:p-8 relative overflow-hidden" x-data="{ activeTab: @entangle('activeTab') }">
    <!-- Animated Glowing Orbs Background -->
    <div class="fixed top-0 left-0 w-[500px] h-[500px] bg-purple-600/20 rounded-full mix-blend-screen filter blur-[120px] opacity-70 animate-pulse pointer-events-none"></div>
    <div class="fixed bottom-0 right-0 w-[600px] h-[600px] bg-cyan-600/10 rounded-full mix-blend-screen filter blur-[150px] opacity-60 animate-pulse pointer-events-none" style="animation-delay: 2s;"></div>
    <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[400px] bg-amber-500/10 rounded-full mix-blend-screen filter blur-[150px] opacity-40 pointer-events-none"></div>

    <div class="max-w-6xl mx-auto relative z-10">
        <div class="mb-12 text-center md:text-left">
            <h1 class="text-5xl font-display font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-fuchsia-400 to-amber-400 tracking-tight drop-shadow-2xl">
                Account Settings
            </h1>
            <p class="text-gray-400 mt-3 text-lg font-medium">Fine-tune your Voicra experience with advanced preferences and security.</p>
        </div>

        <div class="flex flex-col md:flex-row gap-8 lg:gap-12">
            <!-- Floating Glass Sidebar -->
            <div class="w-full md:w-72 flex-shrink-0">
                <nav class="bg-white/[0.03] backdrop-blur-2xl border border-white/10 rounded-[2rem] p-3 shadow-[0_8px_32px_rgba(0,0,0,0.3)] flex md:flex-col space-x-2 md:space-x-0 md:space-y-2 overflow-x-auto hide-scrollbar sticky top-8">
                    <!-- Profile Tab -->
                    <button @click="activeTab = 'profile'" 
                            :class="activeTab === 'profile' ? 'bg-gradient-to-r from-fuchsia-500/20 to-purple-500/10 text-fuchsia-300 border-fuchsia-500/30' : 'text-gray-400 hover:bg-white/5 hover:text-white border-transparent'" 
                            class="flex items-center px-5 py-4 rounded-3xl transition-all duration-500 cursor-pointer min-w-[150px] md:w-full text-left border relative group overflow-hidden">
                        <div x-show="activeTab === 'profile'" class="absolute inset-0 bg-gradient-to-r from-fuchsia-500/10 to-transparent pointer-events-none" x-transition.opacity></div>
                        <svg class="w-5 h-5 mr-4 transition-transform duration-300 group-hover:scale-110 group-hover:text-fuchsia-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span class="font-bold tracking-wide">Profile</span>
                    </button>
                    
                    <!-- Preferences Tab -->
                    <button @click="activeTab = 'preferences'" 
                            :class="activeTab === 'preferences' ? 'bg-gradient-to-r from-cyan-500/20 to-blue-500/10 text-cyan-300 border-cyan-500/30' : 'text-gray-400 hover:bg-white/5 hover:text-white border-transparent'" 
                            class="flex items-center px-5 py-4 rounded-3xl transition-all duration-500 cursor-pointer min-w-[150px] md:w-full text-left border relative group overflow-hidden">
                        <div x-show="activeTab === 'preferences'" class="absolute inset-0 bg-gradient-to-r from-cyan-500/10 to-transparent pointer-events-none" x-transition.opacity></div>
                        <svg class="w-5 h-5 mr-4 transition-transform duration-300 group-hover:scale-110 group-hover:text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        <span class="font-bold tracking-wide">Preferences</span>
                    </button>

                    <!-- Subscription Tab -->
                    <button @click="activeTab = 'subscription'" 
                            :class="activeTab === 'subscription' ? 'bg-gradient-to-r from-amber-500/20 to-orange-500/10 text-amber-300 border-amber-500/30' : 'text-gray-400 hover:bg-white/5 hover:text-white border-transparent'" 
                            class="flex items-center px-5 py-4 rounded-3xl transition-all duration-500 cursor-pointer min-w-[150px] md:w-full text-left border relative group overflow-hidden">
                        <div x-show="activeTab === 'subscription'" class="absolute inset-0 bg-gradient-to-r from-amber-500/10 to-transparent pointer-events-none" x-transition.opacity></div>
                        <svg class="w-5 h-5 mr-4 transition-transform duration-300 group-hover:scale-110 group-hover:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                        <span class="font-bold tracking-wide">Subscription</span>
                    </button>
                    
                    <!-- Security Tab -->
                    <button @click="activeTab = 'security'" 
                            :class="activeTab === 'security' ? 'bg-gradient-to-r from-emerald-500/20 to-teal-500/10 text-emerald-300 border-emerald-500/30' : 'text-gray-400 hover:bg-white/5 hover:text-white border-transparent'" 
                            class="flex items-center px-5 py-4 rounded-3xl transition-all duration-500 cursor-pointer min-w-[150px] md:w-full text-left border relative group overflow-hidden">
                        <div x-show="activeTab === 'security'" class="absolute inset-0 bg-gradient-to-r from-emerald-500/10 to-transparent pointer-events-none" x-transition.opacity></div>
                        <svg class="w-5 h-5 mr-4 transition-transform duration-300 group-hover:scale-110 group-hover:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                        <span class="font-bold tracking-wide">Security</span>
                    </button>

                    <!-- Data & Export Tab -->
                    <button @click="activeTab = 'data'" 
                            :class="activeTab === 'data' ? 'bg-gradient-to-r from-blue-500/20 to-indigo-500/10 text-blue-300 border-blue-500/30' : 'text-gray-400 hover:bg-white/5 hover:text-white border-transparent'" 
                            class="flex items-center px-5 py-4 rounded-3xl transition-all duration-500 cursor-pointer min-w-[150px] md:w-full text-left border relative group overflow-hidden">
                        <div x-show="activeTab === 'data'" class="absolute inset-0 bg-gradient-to-r from-blue-500/10 to-transparent pointer-events-none" x-transition.opacity></div>
                        <svg class="w-5 h-5 mr-4 transition-transform duration-300 group-hover:scale-110 group-hover:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        <span class="font-bold tracking-wide">My Data</span>
                    </button>
                    
                    <hr class="border-white/10 my-2 mx-4">

                    <!-- Danger Zone -->
                    <button @click="activeTab = 'danger'" 
                            :class="activeTab === 'danger' ? 'bg-gradient-to-r from-red-600/30 to-rose-600/10 text-red-400 border-red-500/40 shadow-[0_0_20px_rgba(239,68,68,0.2)]' : 'text-red-500/70 hover:bg-red-500/10 hover:text-red-400 border-transparent'" 
                            class="flex items-center px-5 py-4 rounded-3xl transition-all duration-500 cursor-pointer min-w-[150px] md:w-full text-left border relative group overflow-hidden">
                        <svg class="w-5 h-5 mr-4 transition-transform duration-300 group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                        <span class="font-bold tracking-wide">Danger Zone</span>
                    </button>
                </nav>
            </div>

            <!-- Content Area -->
            <div class="flex-1 relative">
                
                <!-- Profile Tab -->
                <div x-show="activeTab === 'profile'" style="display: none;" 
                     class="bg-white/[0.02] backdrop-blur-3xl border border-white/10 rounded-[2.5rem] p-8 md:p-12 shadow-[0_8px_32px_rgba(0,0,0,0.4)]"
                     x-transition:enter="transition ease-out duration-500" 
                     x-transition:enter-start="opacity-0 translate-y-8 scale-95" 
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                    
                    <!-- Avatar Header -->
                    <div class="flex items-center gap-8 mb-12">
                        <div class="w-32 h-32 rounded-[2rem] bg-gradient-to-tr from-fuchsia-500 via-purple-500 to-cyan-500 p-1 shadow-[0_0_30px_rgba(168,85,247,0.4)] group relative rotate-3 hover:rotate-0 transition-transform duration-500">
                            <div class="w-full h-full rounded-[1.8rem] bg-[#030712] flex items-center justify-center overflow-hidden">
                                <span class="text-5xl font-display font-black text-transparent bg-clip-text bg-gradient-to-br from-fuchsia-400 to-cyan-400">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <h2 class="text-4xl font-display font-bold text-white mb-2">{{ $user->name }}</h2>
                            <p class="text-gray-400 text-lg font-medium">{{ $user->email }}</p>
                            <span class="mt-3 inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold tracking-wide {{ $user->isPremium() ? 'bg-gradient-to-r from-amber-500/20 to-orange-500/20 text-amber-400 border border-amber-500/30' : 'bg-white/10 text-gray-300' }}">
                                {{ $user->isPremium() ? 'Premium' : 'Free Memory' }}
                            </span>
                        </div>
                    </div>

                    <div class="min-h-[80px] mb-2">
                        @if(session()->has('profile_saved'))
                            <div class="p-4 mb-8 rounded-2xl bg-fuchsia-500/10 border border-fuchsia-500/30 text-fuchsia-300 text-sm font-bold flex items-center gap-3 shadow-[0_0_15px_rgba(217,70,239,0.2)]" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                {{ session('profile_saved') }}
                            </div>
                        @endif
                    </div>

                    <form wire:submit="updateProfile" class="space-y-8">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 ml-2" for="name">Display Name</label>
                            <div class="relative group">
                                <input wire:model.blur="name" type="text" id="name" class="w-full bg-black/40 border border-white/10 rounded-2xl px-6 py-4 text-white text-lg focus:outline-none focus:border-fuchsia-500/50 focus:ring-1 focus:ring-fuchsia-500/50 transition-all shadow-inner">
                                <div class="absolute inset-0 rounded-2xl bg-gradient-to-r from-fuchsia-500/20 to-cyan-500/20 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none mix-blend-screen"></div>
                            </div>
                            @error('name') <span class="text-rose-400 text-sm mt-2 block ml-2 font-medium">{{ $message }}</span> @enderror
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 ml-2" for="email">Email Address</label>
                            <div class="flex flex-col sm:flex-row items-stretch gap-4">
                                <div class="flex-1 relative group">
                                    <input wire:model.blur="email" type="email" id="email" class="w-full bg-black/40 border border-white/10 rounded-2xl px-6 py-4 text-white text-lg focus:outline-none focus:border-fuchsia-500/50 focus:ring-1 focus:ring-fuchsia-500/50 transition-all shadow-inner">
                                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-r from-fuchsia-500/20 to-cyan-500/20 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none mix-blend-screen"></div>
                                </div>
                                <button type="button" wire:click="confirmEmailChange" class="px-8 py-4 bg-white/5 hover:bg-white/10 border border-white/10 rounded-2xl font-bold text-white transition-all hover:scale-[1.02] active:scale-95 shadow-lg">Change</button>
                            </div>
                            @error('email') <span class="text-rose-400 text-sm mt-2 block ml-2 font-medium">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-6">
                            <button type="submit" class="w-full sm:w-auto px-10 py-4 bg-gradient-to-r from-fuchsia-600 to-purple-600 hover:from-fuchsia-500 hover:to-purple-500 text-white rounded-2xl font-bold text-lg shadow-[0_0_30px_rgba(192,38,211,0.4)] hover:shadow-[0_0_40px_rgba(192,38,211,0.6)] transition-all hover:-translate-y-1 active:translate-y-0 active:scale-95">
                                Save Profile
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Preferences Tab -->
                <div x-show="activeTab === 'preferences'" style="display: none;" 
                     class="bg-white/[0.02] backdrop-blur-3xl border border-white/10 rounded-[2.5rem] p-8 md:p-12 shadow-[0_8px_32px_rgba(0,0,0,0.4)]"
                     x-transition:enter="transition ease-out duration-500" 
                     x-transition:enter-start="opacity-0 translate-y-8 scale-95" 
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                    
                    <h2 class="text-3xl font-display font-bold text-white mb-8 border-b border-white/10 pb-6">General Preferences</h2>
                    
                    <!-- Persistent wrapper for flash messages to prevent Morphdom sibling shifting -->
                    <div class="min-h-[80px] mb-2">
                        @if(session()->has('general_prefs_saved') || session()->has('notification_saved'))
                            <div class="p-4 mb-8 rounded-2xl bg-cyan-500/10 border border-cyan-500/30 text-cyan-300 text-sm font-bold flex items-center gap-3 shadow-[0_0_15px_rgba(6,182,212,0.2)]" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                Preferences successfully updated.
                            </div>
                        @endif
                    </div>

                    <div class="space-y-10">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <!-- Theme Selection -->
                            <div>
                                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-4 ml-2">App Theme</label>
                                <div class="relative bg-black/40 border border-white/10 rounded-2xl p-2 flex gap-2">
                                    <button wire:click="$set('theme', 'light')" class="flex-1 py-3 rounded-xl font-bold text-sm transition-all {{ $theme === 'light' ? 'bg-white text-black shadow-lg' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Light</button>
                                    <button wire:click="$set('theme', 'dark')" class="flex-1 py-3 rounded-xl font-bold text-sm transition-all {{ $theme === 'dark' ? 'bg-gray-800 text-white shadow-lg' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">Dark</button>
                                    <button wire:click="$set('theme', 'system')" class="flex-1 py-3 rounded-xl font-bold text-sm transition-all {{ $theme === 'system' ? 'bg-gradient-to-r from-cyan-500 to-blue-500 text-white shadow-lg' : 'text-gray-400 hover:text-white hover:bg-white/5' }}">System</button>
                                </div>
                            </div>

                            <!-- Language Selection -->
                            <div>
                                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-4 ml-2">Language</label>
                                <select wire:model.live="language" class="w-full bg-black/40 border border-white/10 rounded-2xl px-6 py-4 text-white text-lg focus:outline-none focus:border-cyan-500/50 focus:ring-1 focus:ring-cyan-500/50 transition-all appearance-none cursor-pointer">
                                    <option value="en" class="bg-gray-900">English (US)</option>
                                    <option value="es" class="bg-gray-900">Español</option>
                                    <option value="fr" class="bg-gray-900">Français</option>
                                    <option value="de" class="bg-gray-900">Deutsch</option>
                                </select>
                            </div>
                        </div>

                        <hr class="border-white/10">

                        <!-- Notification Toggles -->
                        <div>
                            <h3 class="text-xl font-bold text-white mb-6">Notifications</h3>
                            <div class="space-y-4">
                                <!-- Toggle -->
                                <label class="flex items-center justify-between cursor-pointer p-5 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-cyan-500/30 hover:bg-cyan-500/5 transition-all group">
                                    <div>
                                        <p class="text-lg font-bold text-white group-hover:text-cyan-300 transition-colors">Weekly Summaries</p>
                                        <p class="text-sm text-gray-400 mt-1">Receive an elegant email summary of your memories.</p>
                                    </div>
                                    <div class="relative ml-4">
                                        <input type="checkbox" wire:model.live="email_weekly_summary" class="sr-only peer">
                                        <div class="w-14 h-8 bg-black/50 border border-white/20 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:shadow-md after:border-gray-300 after:border after:rounded-full after:h-7 after:w-7 after:transition-all peer-checked:bg-cyan-500 peer-checked:border-cyan-400 shadow-inner"></div>
                                    </div>
                                </label>

                                <label class="flex items-center justify-between cursor-pointer p-5 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-cyan-500/30 hover:bg-cyan-500/5 transition-all group">
                                    <div>
                                        <p class="text-lg font-bold text-white group-hover:text-cyan-300 transition-colors">Feature Announcements</p>
                                        <p class="text-sm text-gray-400 mt-1">Get emails about new Voicra features.</p>
                                    </div>
                                    <div class="relative ml-4">
                                        <input type="checkbox" wire:model.live="email_new_feature_announcements" class="sr-only peer">
                                        <div class="w-14 h-8 bg-black/50 border border-white/20 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:shadow-md after:border-gray-300 after:border after:rounded-full after:h-7 after:w-7 after:transition-all peer-checked:bg-cyan-500 peer-checked:border-cyan-400 shadow-inner"></div>
                                    </div>
                                </label>

                                <label class="flex items-center justify-between cursor-pointer p-5 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-cyan-500/30 hover:bg-cyan-500/5 transition-all group">
                                    <div>
                                        <p class="text-lg font-bold text-white group-hover:text-cyan-300 transition-colors">Browser Push Notifications</p>
                                        <p class="text-sm text-gray-400 mt-1">Receive alerts directly in your browser.</p>
                                    </div>
                                    <div class="relative ml-4">
                                        <input type="checkbox" wire:model.live="browser_push_enabled" class="sr-only peer">
                                        <div class="w-14 h-8 bg-black/50 border border-white/20 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:shadow-md after:border-gray-300 after:border after:rounded-full after:h-7 after:w-7 after:transition-all peer-checked:bg-cyan-500 peer-checked:border-cyan-400 shadow-inner"></div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Subscription Tab -->
                <div x-show="activeTab === 'subscription'" style="display: none;" 
                     class="bg-white/[0.02] backdrop-blur-3xl border border-white/10 rounded-[2.5rem] p-8 md:p-12 shadow-[0_8px_32px_rgba(0,0,0,0.4)]"
                     x-transition:enter="transition ease-out duration-500" 
                     x-transition:enter-start="opacity-0 translate-y-8 scale-95" 
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                    
                    <h2 class="text-3xl font-display font-bold text-white mb-8">Subscription & Limits</h2>
                    
                    <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-amber-500/10 to-orange-600/5 border border-amber-500/30 p-10 shadow-[0_0_50px_rgba(245,158,11,0.15)] group mb-8">
                        <!-- Shimmer animation on hover -->
                        <div class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/10 to-transparent group-hover:animate-[shimmer_1.5s_infinite]"></div>
                        
                        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-8 mb-8">
                            <div>
                                <div class="flex items-center gap-4 mb-3">
                                    <h3 class="text-4xl font-display font-black text-transparent bg-clip-text bg-gradient-to-r from-amber-300 to-orange-400">
                                        {{ $user->currentPlan ? $user->currentPlan->name : ($user->isPremium() ? 'Premium' : 'Free Memory') }}
                                    </h3>
                                    
                                    @if($user->hasActiveSubscription())
                                        <span class="px-4 py-1.5 bg-emerald-500/20 text-emerald-300 rounded-full text-xs font-black uppercase tracking-widest border border-emerald-500/50 shadow-[0_0_15px_rgba(16,185,129,0.4)] animate-pulse">Active</span>
                                    @elseif($user->isInGracePeriod())
                                        <span class="px-4 py-1.5 bg-rose-500/20 text-rose-300 rounded-full text-xs font-black uppercase tracking-widest border border-rose-500/50">Canceling</span>
                                    @else
                                        <span class="px-4 py-1.5 bg-gray-500/20 text-gray-300 rounded-full text-xs font-black uppercase tracking-widest border border-gray-500/50">Free</span>
                                    @endif
                                </div>
                                <p class="text-amber-200/70 text-lg font-medium">
                                    @if($user->hasActiveSubscription())
                                        Renews on {{ $user->subscription_ends_at ? $user->subscription_ends_at->format('M j, Y') : 'your next billing date' }}.
                                    @elseif($user->isInGracePeriod())
                                        Access ends in {{ now()->diffInDays($user->subscription_ends_at) }} days ({{ $user->subscription_ends_at->format('M j, Y') }}).
                                    @else
                                        Basic features included. Upgrade to unlock full potential.
                                    @endif
                                </p>
                            </div>
                            
                            <button wire:click="redirectToBilling" class="px-10 py-4 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-400 hover:to-orange-500 text-white rounded-2xl font-bold text-lg shadow-[0_0_30px_rgba(245,158,11,0.4)] transition-all hover:scale-105 active:scale-95 flex-shrink-0">
                                {{ $user->hasActiveSubscription() || $user->isInGracePeriod() ? 'Manage Billing' : 'Upgrade Now' }}
                            </button>
                        </div>

                        <div class="relative z-10 bg-black/40 rounded-2xl p-8 border border-amber-500/20 shadow-inner">
                            <div class="flex justify-between text-sm mb-4">
                                <span class="text-amber-200/70 font-bold uppercase tracking-widest">Conversations Usage</span>
                                <span class="text-white font-black text-xl">{{ $usage }} / <span class="text-amber-400">{{ $planLimit === null || $planLimit === 999999 ? 'Unlimited' : $planLimit }}</span></span>
                            </div>
                            <div class="w-full h-4 bg-black/60 rounded-full overflow-hidden shadow-inner p-0.5 border border-white/5">
                                <div class="h-full bg-gradient-to-r from-amber-500 to-orange-500 rounded-full transition-all duration-1000 ease-out shadow-[0_0_15px_rgba(245,158,11,0.8)]" style="width: {{ $planLimit === null || $planLimit === 999999 ? '100' : min(($usage / max($planLimit, 1)) * 100, 100) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security Tab -->
                <div x-show="activeTab === 'security'" style="display: none;" 
                     class="bg-white/[0.02] backdrop-blur-3xl border border-white/10 rounded-[2.5rem] p-8 md:p-12 shadow-[0_8px_32px_rgba(0,0,0,0.4)]"
                     x-transition:enter="transition ease-out duration-500" 
                     x-transition:enter-start="opacity-0 translate-y-8 scale-95" 
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                    
                    <h2 class="text-3xl font-display font-bold text-white mb-8 border-b border-white/10 pb-6">Account Security</h2>

                    <div class="min-h-[80px] mb-2">
                        @if(session()->has('password_saved') || session()->has('sessions_cleared'))
                            <div class="p-4 mb-8 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-bold flex items-center gap-3 shadow-[0_0_15px_rgba(16,185,129,0.2)]" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                {{ session('password_saved') ?? session('sessions_cleared') }}
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-12">
                        <!-- Update Password -->
                        <div>
                            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                                <svg class="w-6 h-6 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                Change Password
                            </h3>
                            <form wire:submit="updatePassword" class="space-y-6">
                                <div>
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 ml-2">Current Password</label>
                                    <input wire:model.blur="current_password" type="password" class="w-full bg-black/40 border border-white/10 rounded-2xl px-5 py-3 text-white focus:outline-none focus:border-emerald-500/50 focus:ring-1 focus:ring-emerald-500/50 transition-all">
                                    @error('current_password') <span class="text-rose-400 text-sm mt-1 block ml-2 font-medium">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 ml-2">New Password</label>
                                    <input wire:model.blur="password" type="password" class="w-full bg-black/40 border border-white/10 rounded-2xl px-5 py-3 text-white focus:outline-none focus:border-emerald-500/50 focus:ring-1 focus:ring-emerald-500/50 transition-all">
                                    @error('password') <span class="text-rose-400 text-sm mt-1 block ml-2 font-medium">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 ml-2">Confirm Password</label>
                                    <input wire:model.blur="password_confirmation" type="password" class="w-full bg-black/40 border border-white/10 rounded-2xl px-5 py-3 text-white focus:outline-none focus:border-emerald-500/50 focus:ring-1 focus:ring-emerald-500/50 transition-all">
                                </div>
                                <button type="submit" class="px-8 py-3 bg-white/5 hover:bg-emerald-500/20 border border-white/10 hover:border-emerald-500/50 text-white hover:text-emerald-300 rounded-2xl font-bold transition-all shadow-lg hover:shadow-[0_0_20px_rgba(16,185,129,0.3)]">Update Password</button>
                            </form>
                        </div>

                        <!-- Browser Sessions -->
                        <div>
                            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                                <svg class="w-6 h-6 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                Browser Sessions
                            </h3>
                            <p class="text-gray-400 text-sm mb-6 leading-relaxed">
                                If necessary, you may log out of all of your other browser sessions across all of your devices. Some of your recent sessions are listed below.
                            </p>
                            
                            <form wire:submit="logoutOtherBrowserSessions" class="bg-black/20 p-6 rounded-[2rem] border border-white/5">
                                <p class="text-sm text-gray-300 mb-4 font-medium">Enter your password to confirm:</p>
                                <input wire:model="current_password" type="password" placeholder="Current Password" class="w-full bg-black/40 border border-white/10 rounded-xl px-5 py-3 text-white focus:outline-none focus:border-emerald-500/50 focus:ring-1 focus:ring-emerald-500/50 transition-all mb-4">
                                <button type="submit" class="w-full px-6 py-3 bg-white/10 hover:bg-white/20 text-white rounded-xl font-bold transition-all">Log Out Other Devices</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- My Data Tab -->
                <div x-show="activeTab === 'data'" style="display: none;" 
                     class="bg-white/[0.02] backdrop-blur-3xl border border-white/10 rounded-[2.5rem] p-8 md:p-12 shadow-[0_8px_32px_rgba(0,0,0,0.4)]"
                     x-transition:enter="transition ease-out duration-500" 
                     x-transition:enter-start="opacity-0 translate-y-8 scale-95" 
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                    
                    <h2 class="text-3xl font-display font-bold text-white mb-8 border-b border-white/10 pb-6">Your Data</h2>

                    <div class="min-h-[80px] mb-2">
                        @if(session()->has('export_started'))
                            <div class="p-4 mb-8 rounded-2xl bg-blue-500/10 border border-blue-500/30 text-blue-300 text-sm font-bold flex items-center gap-3 shadow-[0_0_15px_rgba(59,130,246,0.2)]" x-data="{ show: true }" x-show="show" x-transition>
                                <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                {{ session('export_started') }}
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-col md:flex-row gap-8 items-center bg-blue-500/5 border border-blue-500/20 rounded-[2rem] p-8 md:p-10">
                        <div class="w-24 h-24 rounded-full bg-blue-500/20 flex items-center justify-center flex-shrink-0 shadow-[0_0_30px_rgba(59,130,246,0.3)]">
                            <svg class="w-10 h-10 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        </div>
                        <div class="text-center md:text-left">
                            <h3 class="text-2xl font-bold text-white mb-2">Download Data Archive</h3>
                            <p class="text-gray-400 mb-6">Request a ZIP file containing all your conversations, audio files, and personal data. This process may take a while depending on your usage.</p>
                            <button wire:click="exportData" class="px-8 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white rounded-xl font-bold shadow-[0_0_20px_rgba(59,130,246,0.4)] transition-all hover:-translate-y-1 active:translate-y-0">Request Data Export</button>
                        </div>
                    </div>
                </div>

                <!-- Danger Zone Tab -->
                <div x-show="activeTab === 'danger'" style="display: none;" 
                     class="bg-white/[0.02] backdrop-blur-3xl border border-white/10 rounded-[2.5rem] p-8 md:p-12 shadow-[0_8px_32px_rgba(0,0,0,0.4)] relative overflow-hidden"
                     x-transition:enter="transition ease-out duration-500" 
                     x-transition:enter-start="opacity-0 translate-y-8 scale-95" 
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                    
                    <div class="absolute -right-20 -top-20 w-64 h-64 bg-red-600/20 rounded-full blur-[80px] pointer-events-none"></div>

                    <h2 class="text-3xl font-display font-black text-transparent bg-clip-text bg-gradient-to-r from-red-500 to-rose-400 mb-2 drop-shadow-[0_0_10px_rgba(239,68,68,0.5)]">Danger Zone</h2>
                    <p class="text-rose-200/60 text-lg mb-10 font-medium">Irreversible actions. Proceed with absolute certainty.</p>
                    
                    <div class="bg-red-500/5 backdrop-blur-md border border-red-500/30 rounded-[2rem] p-8 md:p-10 relative">
                        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-8">
                            <div class="flex-1">
                                <h3 class="text-2xl font-bold text-white mb-3">Delete Account</h3>
                                <p class="text-gray-400 leading-relaxed text-lg">
                                    Once you delete your account, there is no going back. All data will be permanently wiped.
                                </p>
                            </div>
                            
                            <button wire:click="confirmDeleteAccount" class="px-8 py-4 bg-red-500/10 hover:bg-red-600 border border-red-500/50 hover:border-transparent text-red-400 hover:text-white rounded-2xl font-bold text-lg shadow-[0_0_20px_rgba(239,68,68,0.2)] hover:shadow-[0_0_30px_rgba(239,68,68,0.5)] transition-all flex items-center gap-3 group flex-shrink-0">
                                <svg class="w-6 h-6 group-hover:animate-ping absolute opacity-0 group-hover:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                <svg class="w-6 h-6 relative z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                Permanently Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <!-- Email Confirmation Modal -->
    <div x-show="$wire.showEmailModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overflow-x-hidden" style="display: none;">
        <div class="fixed inset-0 bg-[#030712]/80 backdrop-blur-xl transition-opacity" x-show="$wire.showEmailModal" x-transition.opacity.duration.300ms wire:click="$set('showEmailModal', false)"></div>
        
        <div class="relative w-full max-w-lg p-10 mx-4 bg-gray-900 border border-fuchsia-500/30 shadow-[0_0_50px_rgba(217,70,239,0.15)] rounded-[2.5rem]"
             x-show="$wire.showEmailModal"
             x-transition:enter="transition ease-out duration-400"
             x-transition:enter-start="opacity-0 scale-90 translate-y-8"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-90 translate-y-8">
            
            <div class="absolute -top-16 -right-16 w-40 h-40 bg-fuchsia-600/20 rounded-full blur-[60px] pointer-events-none"></div>

            <h3 class="text-3xl font-display font-bold text-white mb-4">Confirm Email Change</h3>
            <p class="text-gray-400 mb-8 text-lg leading-relaxed">
                Changing your email requires verification. For security, you will be logged out upon confirmation.
            </p>
            
            <div class="flex flex-col sm:flex-row justify-end gap-4 mt-8">
                <button wire:click="$set('showEmailModal', false)" type="button" class="px-8 py-4 bg-white/5 hover:bg-white/10 text-white rounded-2xl font-bold transition-all">Cancel</button>
                <button wire:click="updateEmail" type="button" class="px-8 py-4 bg-gradient-to-r from-fuchsia-600 to-purple-600 hover:from-fuchsia-500 hover:to-purple-500 text-white rounded-2xl font-bold shadow-lg shadow-fuchsia-500/30 transition-all hover:-translate-y-1">Confirm Change</button>
            </div>
        </div>
    </div>

    <!-- Delete Account Modal -->
    <div x-show="$wire.showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overflow-x-hidden" style="display: none;">
        <div class="fixed inset-0 bg-[#030712]/90 backdrop-blur-2xl transition-opacity" x-show="$wire.showDeleteModal" x-transition.opacity.duration.300ms wire:click="$set('showDeleteModal', false)"></div>
        
        <div class="relative w-full max-w-xl p-10 mx-4 bg-black border border-red-500/40 shadow-[0_0_80px_rgba(239,68,68,0.2)] rounded-[2.5rem]"
             x-show="$wire.showDeleteModal"
             x-transition:enter="transition ease-[cubic-bezier(0.34,1.56,0.64,1)] duration-500"
             x-transition:enter-start="opacity-0 scale-75"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-90">
            
            <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-red-600 via-rose-500 to-red-600"></div>

            <div class="flex items-center justify-center w-20 h-20 mx-auto bg-red-500/10 rounded-full mb-8 border border-red-500/20 shadow-[0_0_30px_rgba(239,68,68,0.3)] animate-pulse">
                <svg class="w-10 h-10 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            
            <h3 class="text-3xl font-display font-black text-white text-center mb-4">Obliterate Account?</h3>
            <p class="text-gray-400 text-center mb-8 text-lg leading-relaxed">
                This is the point of no return. To confirm, type your email <br> (<b class="text-red-400 select-all">{{ $user->email }}</b>) below.
            </p>
            
            <div class="mb-10">
                <input wire:model.live="delete_confirmation_email" type="text" placeholder="{{ $user->email }}" class="w-full bg-red-500/5 border border-red-500/30 rounded-2xl px-6 py-4 text-center text-white text-xl focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 transition-all shadow-inner">
                @error('delete_confirmation_email') <span class="text-red-400 text-sm mt-3 block text-center font-bold animate-bounce">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col gap-4">
                <button wire:click="deleteAccount" type="button" class="w-full px-8 py-5 bg-red-600 hover:bg-red-500 text-white rounded-2xl font-black text-xl disabled:opacity-30 disabled:cursor-not-allowed shadow-[0_0_20px_rgba(239,68,68,0.4)] transition-all uppercase tracking-widest" {{ $delete_confirmation_email !== $user->email ? 'disabled' : '' }}>
                    Yes, Destroy Everything
                </button>
                <button wire:click="$set('showDeleteModal', false)" type="button" class="w-full px-8 py-4 bg-white/5 hover:bg-white/10 text-white rounded-2xl font-bold text-lg transition-all">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Custom Styles for Shimmer Animation -->
    <style>
        @keyframes shimmer {
            100% {
                transform: translateX(100%);
            }
        }
    </style>
</div>

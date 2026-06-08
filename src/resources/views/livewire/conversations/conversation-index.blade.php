<div class="min-h-screen bg-[#0a0f1e] text-gray-200 p-4 md:p-8" x-data="{ showArchived: @entangle('showArchived') }">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-3xl font-bold text-white tracking-tight">Conversations</h1>
            <button wire:click="toggleArchive" class="flex items-center px-4 py-3 rounded-lg bg-[#1e2a3a] hover:bg-[#2a3a4f] transition-colors duration-200 cursor-pointer min-w-[44px] min-h-[44px]">
                <span x-text="showArchived ? 'View Active' : 'View Archived'" class="text-sm font-medium text-gray-300"></span>
            </button>
        </div>

        <div class="space-y-4">
            <div wire:loading.delay class="w-full space-y-4">
                <div class="h-24 bg-[#1e2a3a] animate-pulse rounded-xl w-full"></div>
                <div class="h-24 bg-[#1e2a3a] animate-pulse rounded-xl w-full"></div>
            </div>

            <div wire:loading.remove.delay class="space-y-4">
                @forelse($conversations as $conversation)
                    <div class="group relative flex items-center bg-[#1e2a3a] rounded-xl p-4 transition-all duration-200 hover:bg-[#2a3a4f] min-h-[88px] cursor-pointer" onclick="window.location.href='{{ route('conversations.show', $conversation->id) }}'">
                        <div class="flex-shrink-0 w-14 h-14 rounded-full bg-[#f59e0b] bg-opacity-20 flex items-center justify-center border border-[#f59e0b] border-opacity-30">
                            <span class="text-[#f59e0b] font-bold text-xl">{{ strtoupper(substr($conversation->persona->name ?? '?', 0, 1)) }}</span>
                        </div>
                        
                        <div class="ml-4 flex-1 overflow-hidden">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-white truncate">{{ $conversation->persona->name ?? 'Unknown' }}</h3>
                                <span class="text-xs text-gray-400 whitespace-nowrap ml-2">{{ $conversation->updated_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-gray-400 truncate mt-1">
                                @php
                                    $lastMsg = $conversation->messages->first();
                                @endphp
                                @if($lastMsg)
                                    {{ Str::limit($lastMsg->content, 60) }}
                                @else
                                    No messages yet.
                                @endif
                            </p>
                        </div>

                        @if($conversation->messages->first() && !$conversation->messages->first()->is_read && $conversation->messages->first()->role === 'persona')
                            <div class="ml-3 w-3 h-3 rounded-full bg-[#f59e0b]"></div>
                        @endif

                        <div class="ml-4 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                            @if($conversation->archived_at)
                                <button wire:click.stop="unarchive({{ $conversation->id }})" class="p-3 text-gray-400 hover:text-white rounded-lg hover:bg-white/5 transition cursor-pointer min-w-[44px] min-h-[44px]">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                </button>
                            @else
                                <button wire:click.stop="archive({{ $conversation->id }})" class="p-3 text-gray-400 hover:text-red-400 rounded-lg hover:bg-white/5 transition cursor-pointer min-w-[44px] min-h-[44px]">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 bg-[#1e2a3a] rounded-xl border border-gray-800">
                        <svg class="mx-auto h-12 w-12 text-gray-500 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <p class="text-gray-400 text-base">No conversations found.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

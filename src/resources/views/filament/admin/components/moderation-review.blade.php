<div class="space-y-6">
    @php
        $messages = $record->conversation?->messages ?? collect();
        $crisis = $messages->contains(fn ($message) => str_contains(strtolower($message->content), 'suicide') || str_contains(strtolower($message->content), 'hurt myself'));
    @endphp

    @if ($crisis || $record->flag_reason === 'crisis_signal')
        <div class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">
            <strong>POTENTIAL CRISIS SIGNAL - consider welfare check</strong>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-lg border border-gray-200 bg-white p-4 lg:col-span-2">
            <h3 class="mb-3 font-semibold">Conversation Thread</h3>
            <div class="space-y-3">
                @foreach ($messages as $message)
                    <div @class([
                        'rounded-lg p-3',
                        'bg-[#f5f0e8]' => ! $message->flagged && $message->id !== $record->highlighted_message_id,
                        'bg-[#c9956c]/20 ring-2 ring-[#c9956c]' => $message->flagged || $message->id === $record->highlighted_message_id,
                    ])>
                        <div class="mb-1 flex items-center justify-between text-xs text-gray-500">
                            <span>{{ ucfirst($message->role) }}</span>
                            <span>{{ optional($message->created_at)->format('M j, Y g:i A') }}</span>
                        </div>
                        <p class="whitespace-pre-wrap text-sm">{{ $message->content }}</p>
                        @if ($message->confidence_score !== null)
                            <span class="mt-2 inline-flex rounded-full bg-white px-2 py-1 text-xs">
                                Confidence {{ number_format($message->confidence_score, 2) }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="space-y-4">
            <section class="rounded-lg border border-gray-200 bg-white p-4">
                <h3 class="mb-2 font-semibold">AI Flag</h3>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-gray-500">Reason</dt><dd>{{ $record->flag_reason }}</dd></div>
                    <div><dt class="text-gray-500">Severity</dt><dd>{{ ucfirst($record->severity) }}</dd></div>
                    <div><dt class="text-gray-500">Confidence</dt><dd>{{ number_format((float) $record->confidence_score, 2) }}</dd></div>
                </dl>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-4">
                <h3 class="mb-2 font-semibold">User Context</h3>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-gray-500">Account age</dt><dd>{{ optional($record->user?->created_at)->diffForHumans() }}</dd></div>
                    <div><dt class="text-gray-500">Total conversations</dt><dd>{{ $record->user?->conversations()->count() ?? 0 }}</dd></div>
                    <div><dt class="text-gray-500">Previous flags</dt><dd>{{ \App\Models\FlaggedConversation::where('user_id', $record->user_id)->where('id', '!=', $record->id)->count() }}</dd></div>
                    <div><dt class="text-gray-500">Subscription</dt><dd>{{ ucfirst($record->user?->subscription_tier ?? 'free') }}</dd></div>
                </dl>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-4">
                <h3 class="mb-2 font-semibold">System Prompt Snapshot</h3>
                <pre class="max-h-64 overflow-auto whitespace-pre-wrap text-xs">{{ $messages->firstWhere('system_prompt_snapshot')?->system_prompt_snapshot ?? 'No snapshot stored.' }}</pre>
            </section>
        </aside>
    </div>
</div>

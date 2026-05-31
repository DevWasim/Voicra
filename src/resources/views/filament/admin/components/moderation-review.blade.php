<div class="admin-stack-lg">
    @php
        $messages = $record->conversation?->messages ?? collect();
        $crisis = $messages->contains(fn ($message) => str_contains(strtolower($message->content), 'suicide') || str_contains(strtolower($message->content), 'hurt myself'));
    @endphp

    @if ($crisis || $record->flag_reason === 'crisis_signal')
        <div class="admin-alert admin-alert-danger">
            <x-heroicon-o-exclamation-triangle />
            <strong>POTENTIAL CRISIS SIGNAL - consider welfare check</strong>
        </div>
    @endif

    <div class="admin-review-layout">
        <section class="admin-review-panel">
            <h3 class="admin-review-title">Conversation Thread</h3>
            <div class="admin-message-list">
                @foreach ($messages as $message)
                    <div @class([
                        'admin-message',
                        'admin-message-highlight' => $message->flagged || $message->id === $record->highlighted_message_id,
                    ])>
                        <div class="admin-message-meta">
                            <span>{{ ucfirst($message->role) }}</span>
                            <span>{{ optional($message->created_at)->format('M j, Y g:i A') }}</span>
                        </div>
                        <p class="admin-message-body">{{ $message->content }}</p>
                        @if ($message->confidence_score !== null)
                            <span class="admin-confidence">
                                Confidence {{ number_format($message->confidence_score, 2) }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="admin-review-aside">
            <section class="admin-review-panel">
                <h3 class="admin-review-title">AI Flag</h3>
                <dl class="admin-data-list">
                    <div class="admin-data-list-row"><dt>Reason</dt><dd>{{ $record->flag_reason }}</dd></div>
                    <div class="admin-data-list-row"><dt>Severity</dt><dd>{{ ucfirst($record->severity) }}</dd></div>
                    <div class="admin-data-list-row"><dt>Confidence</dt><dd>{{ number_format((float) $record->confidence_score, 2) }}</dd></div>
                </dl>
            </section>

            <section class="admin-review-panel">
                <h3 class="admin-review-title">User Context</h3>
                <dl class="admin-data-list">
                    <div class="admin-data-list-row"><dt>Account age</dt><dd>{{ optional($record->user?->created_at)->diffForHumans() }}</dd></div>
                    <div class="admin-data-list-row"><dt>Total conversations</dt><dd>{{ $record->user?->conversations()->count() ?? 0 }}</dd></div>
                    <div class="admin-data-list-row"><dt>Previous flags</dt><dd>{{ \App\Models\FlaggedConversation::where('user_id', $record->user_id)->where('id', '!=', $record->id)->count() }}</dd></div>
                    <div class="admin-data-list-row"><dt>Subscription</dt><dd>{{ ucfirst($record->user?->subscription_tier ?? 'free') }}</dd></div>
                </dl>
            </section>

            <section class="admin-review-panel">
                <h3 class="admin-review-title">System Prompt Snapshot</h3>
                <pre class="admin-pre">{{ $messages->firstWhere('system_prompt_snapshot')?->system_prompt_snapshot ?? 'No snapshot stored.' }}</pre>
            </section>
        </aside>
    </div>
</div>

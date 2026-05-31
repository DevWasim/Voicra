<x-filament-panels::page>
    @if (! $this->authenticated)
        <div class="admin-auth-wrap">
            <div class="admin-auth-panel">
                <div class="admin-auth-head">
                    <div class="admin-auth-icon">
                        <x-heroicon-o-shield-check />
                    </div>
                    <h2 class="admin-auth-title">Security Verification</h2>
                    <p class="admin-auth-copy">Re-enter your admin password to unlock the API Vault.</p>
                </div>

                <form wire:submit="verifyPassword" class="admin-auth-form">
                    <div class="mb-4">
                        <label for="confirmPassword" class="sr-only">Password</label>
                        <input
                            wire:model="confirmPassword"
                            id="confirmPassword"
                            type="password"
                            placeholder="Enter your admin password"
                            autocomplete="current-password"
                            required
                            class="admin-input"
                        />
                    </div>

                    <x-filament::button type="submit" class="w-full" icon="heroicon-o-lock-open" size="lg">
                        Unlock API Vault
                    </x-filament::button>
                </form>

                <div class="admin-alert admin-alert-warning mt-5">
                    <x-heroicon-o-exclamation-triangle />
                    <span>All key operations are logged in the audit trail.</span>
                </div>
            </div>
        </div>
    @else
        <div class="admin-status-bar">
            <span class="admin-pill admin-pill-success">
                <x-heroicon-o-shield-check />
                AES-256 Encrypted
            </span>
            <span class="admin-pill admin-pill-primary">
                <x-heroicon-o-clipboard-document-list />
                Audit Logged
            </span>
            <span class="admin-pill admin-pill-primary">
                <x-heroicon-o-lock-closed />
                Super Admin Only
            </span>
            <span class="admin-pill">
                <x-heroicon-o-finger-print />
                Re-authenticated
            </span>
        </div>

        @php
            $statuses = $this->getProviderStatus();
        @endphp

        <div class="api-vault-grid">
            @foreach ($statuses as $slug => $provider)
                @php
                    $iconClass = 'admin-icon-color-' . ($provider['color'] ?? 'slate');
                    $result = $provider['test_result'];

                    if ($result) {
                        $statusLabel = match ($result['status']) {
                            'ok' => 'Live',
                            'auth_error' => 'Auth Fail',
                            'not_configured' => 'Not Set',
                            default => 'Error',
                        };
                        $statusClass = $result['status'] === 'ok'
                            ? 'admin-pill admin-pill-success'
                            : ($result['status'] === 'not_configured' ? 'admin-pill' : 'admin-pill admin-pill-danger');
                    } elseif ($provider['has_key'] && $provider['enabled']) {
                        $statusLabel = 'Active';
                        $statusClass = 'admin-pill admin-pill-success';
                    } elseif ($provider['has_key'] && ! $provider['enabled']) {
                        $statusLabel = 'Paused';
                        $statusClass = 'admin-pill admin-pill-warning';
                    } else {
                        $statusLabel = 'Not Set';
                        $statusClass = 'admin-pill';
                    }
                @endphp

                <div class="admin-card">
                    <div class="admin-card-main">
                        <div class="admin-card-title-row">
                            <div class="admin-icon-tile {{ $iconClass }}">
                                @svg($provider['icon'], 'h-4 w-4')
                            </div>
                            <div class="min-w-0">
                                <h3 class="admin-card-title admin-truncate">{{ $provider['label'] }}</h3>
                                <p class="admin-card-description admin-truncate">{{ $provider['description'] }}</p>
                            </div>
                        </div>

                        <span class="{{ $statusClass }}">
                            <span class="admin-dot"></span>
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="admin-card-footer">
                        <div class="min-w-0">
                            <code class="admin-key">{{ $provider['masked'] }}</code>
                            @if ($provider['last_updated'])
                                <span class="admin-timestamp" title="{{ $provider['last_updated_exact'] }}">{{ $provider['last_updated'] }}</span>
                            @endif
                        </div>

                        <button
                            wire:click="testProvider('{{ $slug }}')"
                            wire:loading.attr="disabled"
                            wire:target="testProvider('{{ $slug }}')"
                            class="admin-action-button"
                        >
                            <span wire:loading.remove wire:target="testProvider('{{ $slug }}')">
                                <x-heroicon-o-signal />
                            </span>
                            <span wire:loading wire:target="testProvider('{{ $slug }}')">
                                <x-heroicon-o-arrow-path class="animate-spin" />
                            </span>
                            Test
                        </button>
                    </div>

                    @if ($provider['test_result'])
                        @php
                            $isOk = $provider['test_result']['status'] === 'ok';
                        @endphp
                        <div @class([
                            'admin-result',
                            'admin-result-success' => $isOk,
                            'admin-result-danger' => ! $isOk,
                        ])>
                            {{ $provider['test_result']['detail'] }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @php
            $minio = $this->getMinioStatus();
        @endphp

        <div class="admin-card api-vault-minio-card">
            <div class="admin-card-main">
                <div class="admin-card-title-row">
                    <div class="admin-icon-tile admin-icon-color-amber">
                        <x-heroicon-o-server-stack />
                    </div>
                    <div class="min-w-0">
                        <h3 class="admin-card-title">Object Storage (MinIO / S3)</h3>
                        <p class="admin-card-description">Audio files, voice samples, and media storage</p>
                    </div>
                </div>

                <div class="admin-status-bar mb-0">
                    @if ($minio['has_endpoint'])
                        <span class="admin-pill admin-pill-success">
                            <span class="admin-dot"></span>
                            Configured
                        </span>
                    @else
                        <span class="admin-pill">
                            <span class="admin-dot"></span>
                            Not Set
                        </span>
                    @endif

                    <button
                        wire:click="testMinio"
                        wire:loading.attr="disabled"
                        wire:target="testMinio"
                        class="admin-action-button"
                    >
                        <span wire:loading.remove wire:target="testMinio"><x-heroicon-o-signal /></span>
                        <span wire:loading wire:target="testMinio"><x-heroicon-o-arrow-path class="animate-spin" /></span>
                        Test
                    </button>
                </div>
            </div>

            <div class="api-vault-minio-grid">
                <div>
                    <span class="admin-meta-label">Endpoint</span>
                    <code class="admin-key">{{ $minio['endpoint'] }}</code>
                </div>
                <div>
                    <span class="admin-meta-label">Access Key</span>
                    <span @class([
                        'admin-meta-value',
                        'admin-meta-value-success' => $minio['has_key'],
                    ])>{{ $minio['has_key'] ? 'Set' : 'Not set' }}</span>
                </div>
                <div>
                    <span class="admin-meta-label">Secret</span>
                    <span @class([
                        'admin-meta-value',
                        'admin-meta-value-success' => $minio['has_secret'],
                    ])>{{ $minio['has_secret'] ? 'Set' : 'Not set' }}</span>
                </div>
                <div>
                    <span class="admin-meta-label">Bucket</span>
                    <code class="admin-key">{{ $minio['bucket'] }}</code>
                </div>
            </div>

            @if ($minio['test_result'])
                @php
                    $isOk = $minio['test_result']['status'] === 'ok';
                @endphp
                <div @class([
                    'admin-result',
                    'admin-result-success' => $isOk,
                    'admin-result-danger' => ! $isOk,
                ])>
                    {{ $minio['test_result']['detail'] }}
                </div>
            @endif
        </div>

        <form wire:submit="save" class="admin-stack-lg mt-5">
            {{ $this->form }}

            <div class="admin-inline-form-actions">
                <x-filament::button type="submit" icon="heroicon-o-lock-closed" size="lg">
                    Save &amp; Encrypt All Keys
                </x-filament::button>
                <p class="admin-muted-copy">
                    All changes are encrypted with AES-256-GCM and logged in the audit trail.
                </p>
            </div>
        </form>
    @endif
</x-filament-panels::page>

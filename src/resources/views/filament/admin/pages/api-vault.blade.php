<x-filament-panels::page>
    {{-- Force layout overrides with high specificity --}}
    <style>
        /* Override Filament's parent grid that forces single column */
        div.fi-page > section > div > div.grid {
            display: block !important;
        }
        /* 3-column grid for provider cards */
        div[data-vault-grid] {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 12px !important;
            margin-bottom: 24px !important;
        }
        /* 4-column detail for MinIO */
        div[data-vault-minio] {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 16px !important;
        }
        @media (max-width: 900px) {
            div[data-vault-grid] { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        }
        @media (max-width: 640px) {
            div[data-vault-grid] { grid-template-columns: 1fr !important; }
            div[data-vault-minio] { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        }
    </style>

    {{-- ─── Password Re-authentication Gate ─────────────────── --}}
    @if (! $this->authenticated)
        <div style="max-width: 24rem; margin: 3rem auto;">
            <div style="background: white; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 2rem; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                <div style="text-align: center;">
                    <div style="width: 3.5rem; height: 3.5rem; margin: 0 auto 1rem; border-radius: 0.875rem; background: linear-gradient(135deg, #6366f1, #7c3aed); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(99,102,241,0.3);">
                        <x-heroicon-o-shield-check style="width: 1.75rem; height: 1.75rem; color: white;" />
                    </div>
                    <h2 style="font-size: 1.25rem; font-weight: 700; color: #0f172a; margin-bottom: 0.25rem;">Security Verification</h2>
                    <p style="font-size: 0.875rem; color: #64748b;">Re-enter your admin password to unlock the API Vault.</p>
                </div>

                <form wire:submit="verifyPassword" style="margin-top: 1.5rem;">
                    <div style="margin-bottom: 1rem;">
                        <label for="confirmPassword" class="sr-only">Password</label>
                        <input
                            wire:model="confirmPassword"
                            id="confirmPassword"
                            type="password"
                            placeholder="Enter your admin password"
                            autocomplete="current-password"
                            required
                            style="display: block; width: 100%; padding: 0.75rem 1rem; border: 1px solid #e2e8f0; border-radius: 0.75rem; background: #f8fafc; font-size: 0.875rem; color: #0f172a; outline: none; transition: all 0.15s; box-sizing: border-box;"
                            onfocus="this.style.borderColor='#6366f1'; this.style.background='white'; this.style.boxShadow='0 0 0 3px rgba(99,102,241,0.1)';"
                            onblur="this.style.borderColor='#e2e8f0'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                        />
                    </div>
                    <x-filament::button type="submit" class="w-full" icon="heroicon-o-lock-open" size="lg">
                        Unlock API Vault
                    </x-filament::button>
                </form>

                <div style="margin-top: 1.25rem; display: flex; align-items: center; gap: 0.5rem; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 0.75rem; padding: 0.625rem 0.75rem; font-size: 0.75rem; color: #92400e;">
                    <x-heroicon-o-exclamation-triangle style="width: 1rem; height: 1rem; flex-shrink: 0; color: #d97706;" />
                    <span>All key operations are logged in the audit trail.</span>
                </div>
            </div>
        </div>
    @else
        {{-- ─── Security Badge Bar ──────────────────────────────── --}}
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
            <span style="display: inline-flex; align-items: center; gap: 0.375rem; background: #ecfdf5; color: #047857; font-size: 0.6875rem; font-weight: 600; padding: 0.25rem 0.75rem; border-radius: 9999px; border: 1px solid #a7f3d0;">
                <x-heroicon-s-shield-check style="width: 0.75rem; height: 0.75rem;" />
                AES-256 Encrypted
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.375rem; background: #eef2ff; color: #4338ca; font-size: 0.6875rem; font-weight: 600; padding: 0.25rem 0.75rem; border-radius: 9999px; border: 1px solid #c7d2fe;">
                <x-heroicon-s-clipboard-document-list style="width: 0.75rem; height: 0.75rem;" />
                Audit Logged
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.375rem; background: #f5f3ff; color: #6d28d9; font-size: 0.6875rem; font-weight: 600; padding: 0.25rem 0.75rem; border-radius: 9999px; border: 1px solid #ddd6fe;">
                <x-heroicon-s-lock-closed style="width: 0.75rem; height: 0.75rem;" />
                Super Admin Only
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.375rem; background: #f8fafc; color: #475569; font-size: 0.6875rem; font-weight: 600; padding: 0.25rem 0.75rem; border-radius: 9999px; border: 1px solid #e2e8f0;">
                <x-heroicon-s-finger-print style="width: 0.75rem; height: 0.75rem;" />
                Re-authenticated
            </span>
        </div>

        {{-- ─── Provider Status Cards (3-Column Grid) ────────────── --}}
        @php
            $statuses = $this->getProviderStatus();
        @endphp

        <div class="api-vault-grid">
            @foreach ($statuses as $slug => $provider)
                @php
                    $colorMap = [
                        'amber' => ['bg' => '#fffbeb', 'text' => '#d97706', 'border' => '#fde68a'],
                        'emerald' => ['bg' => '#ecfdf5', 'text' => '#059669', 'border' => '#a7f3d0'],
                        'sky' => ['bg' => '#f0f9ff', 'text' => '#0284c7', 'border' => '#bae6fd'],
                        'violet' => ['bg' => '#f5f3ff', 'text' => '#7c3aed', 'border' => '#ddd6fe'],
                        'rose' => ['bg' => '#fff1f2', 'text' => '#e11d48', 'border' => '#fecdd3'],
                        'slate' => ['bg' => '#f8fafc', 'text' => '#475569', 'border' => '#e2e8f0'],
                    ];
                    $c = $colorMap[$provider['color']] ?? $colorMap['slate'];
                @endphp
                <div style="background: white; border: 1px solid #e2e8f0; border-radius: 0.75rem; overflow: hidden; transition: box-shadow 0.2s, border-color 0.2s;"
                     onmouseenter="this.style.boxShadow='0 4px 12px rgba(0,0,0,0.06)'; this.style.borderColor='#cbd5e1';"
                     onmouseleave="this.style.boxShadow='none'; this.style.borderColor='#e2e8f0';">
                    {{-- Top: Icon + Name + Status --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1rem 0.75rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem; min-width: 0;">
                            <div style="width: 2.25rem; height: 2.25rem; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 0.5rem; background: {{ $c['bg'] }}; color: {{ $c['text'] }};">
                                @svg($provider['icon'], 'h-4 w-4')
                            </div>
                            <div style="min-width: 0;">
                                <h3 style="font-size: 0.8125rem; font-weight: 600; color: #0f172a; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $provider['label'] }}</h3>
                                <p style="font-size: 0.6875rem; color: #94a3b8; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $provider['description'] }}</p>
                            </div>
                        </div>

                        {{-- Status Pill --}}
                        @if ($provider['test_result'])
                            @php
                                $result = $provider['test_result'];
                                $statusColors = match($result['status']) { 'ok' => ['bg' => '#ecfdf5', 'text' => '#047857', 'dot' => '#10b981'], 'auth_error', 'error' => ['bg' => '#fef2f2', 'text' => '#dc2626', 'dot' => '#ef4444'], default => ['bg' => '#f8fafc', 'text' => '#64748b', 'dot' => '#94a3b8'] };
                            @endphp
                            <span style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 0.25rem; background: {{ $statusColors['bg'] }}; color: {{ $statusColors['text'] }}; font-size: 0.625rem; font-weight: 600; padding: 0.125rem 0.5rem; border-radius: 9999px;">
                                <span style="width: 0.375rem; height: 0.375rem; border-radius: 50%; background: {{ $statusColors['dot'] }};"></span>
                                {{ match($result['status']) { 'ok' => 'Live', 'auth_error' => 'Auth Fail', 'not_configured' => 'Not Set', default => 'Error' } }}
                            </span>
                        @elseif ($provider['has_key'] && $provider['enabled'])
                            <span style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 0.25rem; background: #ecfdf5; color: #047857; font-size: 0.625rem; font-weight: 600; padding: 0.125rem 0.5rem; border-radius: 9999px;">
                                <span style="width: 0.375rem; height: 0.375rem; border-radius: 50%; background: #10b981;"></span>
                                Active
                            </span>
                        @elseif ($provider['has_key'] && !$provider['enabled'])
                            <span style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 0.25rem; background: #fffbeb; color: #d97706; font-size: 0.625rem; font-weight: 600; padding: 0.125rem 0.5rem; border-radius: 9999px;">
                                <span style="width: 0.375rem; height: 0.375rem; border-radius: 50%; background: #f59e0b;"></span>
                                Paused
                            </span>
                        @else
                            <span style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 0.25rem; background: #f8fafc; color: #94a3b8; font-size: 0.625rem; font-weight: 600; padding: 0.125rem 0.5rem; border-radius: 9999px;">
                                <span style="width: 0.375rem; height: 0.375rem; border-radius: 50%; background: #cbd5e1;"></span>
                                Not Set
                            </span>
                        @endif
                    </div>

                    {{-- Bottom: Masked Key + Test --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #f1f5f9; background: #f8fafc; padding: 0.625rem 1rem;">
                        <div style="min-width: 0;">
                            <code style="font-size: 0.6875rem; color: #64748b; letter-spacing: 0.025em; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $provider['masked'] }}</code>
                            @if ($provider['last_updated'])
                                <span style="font-size: 0.625rem; color: #94a3b8;" title="{{ $provider['last_updated_exact'] }}">{{ $provider['last_updated'] }}</span>
                            @endif
                        </div>
                        <button
                            wire:click="testProvider('{{ $slug }}')"
                            wire:loading.attr="disabled"
                            wire:target="testProvider('{{ $slug }}')"
                            style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 0.25rem; background: white; border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0.375rem 0.625rem; font-size: 0.6875rem; font-weight: 500; color: #64748b; cursor: pointer; transition: all 0.15s;"
                            onmouseenter="this.style.color='#4f46e5'; this.style.borderColor='#c7d2fe';"
                            onmouseleave="this.style.color='#64748b'; this.style.borderColor='#e2e8f0';"
                        >
                            <span wire:loading.remove wire:target="testProvider('{{ $slug }}')">
                                <x-heroicon-o-signal style="width: 0.75rem; height: 0.75rem;" />
                            </span>
                            <span wire:loading wire:target="testProvider('{{ $slug }}')">
                                <x-heroicon-o-arrow-path style="width: 0.75rem; height: 0.75rem; animation: spin 1s linear infinite;" />
                            </span>
                            Test
                        </button>
                    </div>

                    {{-- Test result banner --}}
                    @if ($provider['test_result'])
                        @php
                            $isOk = $provider['test_result']['status'] === 'ok';
                        @endphp
                        <div style="padding: 0.375rem 1rem; font-size: 0.6875rem; border-top: 1px solid {{ $isOk ? '#d1fae5' : '#fee2e2' }}; background: {{ $isOk ? '#ecfdf5' : '#fef2f2' }}; color: {{ $isOk ? '#047857' : '#dc2626' }};">
                            {{ $provider['test_result']['detail'] }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- ─── Object Storage Card ─────────────────────────────── --}}
        @php
            $minio = $this->getMinioStatus();
        @endphp
        <div style="margin-bottom: 2rem; margin-top: 2rem; background: white; border: 1px solid #e2e8f0; border-radius: 0.75rem; overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 2.25rem; height: 2.25rem; display: flex; align-items: center; justify-content: center; border-radius: 0.5rem; background: #fff7ed; color: #ea580c;">
                        <x-heroicon-o-server-stack style="width: 1rem; height: 1rem;" />
                    </div>
                    <div>
                        <h3 style="font-size: 0.8125rem; font-weight: 600; color: #0f172a; margin: 0;">Object Storage (MinIO / S3)</h3>
                        <p style="font-size: 0.6875rem; color: #94a3b8; margin: 0;">Audio files, voice samples, and media storage</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    @if ($minio['has_endpoint'])
                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; background: #ecfdf5; color: #047857; font-size: 0.625rem; font-weight: 600; padding: 0.125rem 0.5rem; border-radius: 9999px;">
                            <span style="width: 0.375rem; height: 0.375rem; border-radius: 50%; background: #10b981;"></span>
                            Configured
                        </span>
                    @else
                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; background: #f8fafc; color: #94a3b8; font-size: 0.625rem; font-weight: 600; padding: 0.125rem 0.5rem; border-radius: 9999px;">
                            <span style="width: 0.375rem; height: 0.375rem; border-radius: 50%; background: #cbd5e1;"></span>
                            Not Set
                        </span>
                    @endif
                    <button
                        wire:click="testMinio"
                        wire:loading.attr="disabled"
                        wire:target="testMinio"
                        style="display: inline-flex; align-items: center; gap: 0.25rem; background: white; border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0.375rem 0.625rem; font-size: 0.6875rem; font-weight: 500; color: #64748b; cursor: pointer; transition: all 0.15s;"
                        onmouseenter="this.style.color='#4f46e5'; this.style.borderColor='#c7d2fe';"
                        onmouseleave="this.style.color='#64748b'; this.style.borderColor='#e2e8f0';"
                    >
                        <span wire:loading.remove wire:target="testMinio"><x-heroicon-o-signal style="width: 0.75rem; height: 0.75rem;" /></span>
                        <span wire:loading wire:target="testMinio"><x-heroicon-o-arrow-path style="width: 0.75rem; height: 0.75rem; animation: spin 1s linear infinite;" /></span>
                        Test
                    </button>
                </div>
            </div>
            <div class="api-vault-minio-detail" style="border-top: 1px solid #f1f5f9; background: #f8fafc; padding: 0.75rem 1.25rem;">
                <div>
                    <span style="display: block; font-size: 0.625rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 0.125rem;">Endpoint</span>
                    <code style="font-size: 0.6875rem; color: #475569;">{{ $minio['endpoint'] }}</code>
                </div>
                <div>
                    <span style="display: block; font-size: 0.625rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 0.125rem;">Access Key</span>
                    <span style="font-size: 0.6875rem; color: {{ $minio['has_key'] ? '#059669' : '#94a3b8' }};">{{ $minio['has_key'] ? '✓ Set' : '— Not set' }}</span>
                </div>
                <div>
                    <span style="display: block; font-size: 0.625rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 0.125rem;">Secret</span>
                    <span style="font-size: 0.6875rem; color: {{ $minio['has_secret'] ? '#059669' : '#94a3b8' }};">{{ $minio['has_secret'] ? '✓ Set' : '— Not set' }}</span>
                </div>
                <div>
                    <span style="display: block; font-size: 0.625rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 0.125rem;">Bucket</span>
                    <code style="font-size: 0.6875rem; color: #475569;">{{ $minio['bucket'] }}</code>
                </div>
            </div>
            @if ($minio['test_result'])
                @php
                    $isOk = $minio['test_result']['status'] === 'ok';
                @endphp
                <div style="padding: 0.5rem 1.25rem; font-size: 0.6875rem; border-top: 1px solid {{ $isOk ? '#d1fae5' : '#fee2e2' }}; background: {{ $isOk ? '#ecfdf5' : '#fef2f2' }}; color: {{ $isOk ? '#047857' : '#dc2626' }};">
                    {{ $minio['test_result']['detail'] }}
                </div>
            @endif
        </div>

        {{-- ─── Key Edit Form ───────────────────────────────────── --}}
        <form wire:submit="save">
            {{ $this->form }}

            <div style="display: flex; align-items: center; gap: 1rem; margin-top: 1rem;">
                <x-filament::button type="submit" icon="heroicon-o-lock-closed" size="lg">
                    Save & Encrypt All Keys
                </x-filament::button>
                <p style="font-size: 0.6875rem; color: #94a3b8;">
                    All changes are encrypted with AES-256-GCM and logged in the audit trail.
                </p>
            </div>
        </form>
    @endif
</x-filament-panels::page>

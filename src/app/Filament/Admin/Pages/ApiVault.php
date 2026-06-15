<?php

namespace App\Filament\Admin\Pages;

use App\Services\Admin\ApiConnectivityService;
use App\Services\Admin\SettingStore;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;

class ApiVault extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'API Vault';

    protected static ?int $navigationSort = 55;

    protected static string $view = 'filament.admin.pages.api-vault';

    protected ?string $maxContentWidth = 'full';

    public bool $authenticated = false;

    public string $confirmPassword = '';

    /** @var array<string, array{status: string, latency_ms: int, detail: string}> */
    public array $testResults = [];

    public ?array $data = [];

    /**
     * Provider definitions — central registry of all supported providers.
     */
    public static function providers(): array
    {
        return [
            'anthropic' => [
                'label' => 'Anthropic (Claude)',
                'icon' => 'heroicon-o-cpu-chip',
                'color' => 'amber',
                'description' => 'Powers AI persona conversations via Claude models.',
                'key_field' => 'anthropic_api_key',
                'toggle_field' => 'anthropic_enabled',
                'key_placeholder' => 'sk-ant-api03-...',
            ],
            'openai' => [
                'label' => 'OpenAI',
                'icon' => 'heroicon-o-sparkles',
                'color' => 'emerald',
                'description' => 'Embeddings and optional GPT-based responses.',
                'key_field' => 'openai_api_key',
                'toggle_field' => 'openai_enabled',
                'key_placeholder' => 'sk-proj-...',
            ],
            'gemini' => [
                'label' => 'Google Gemini',
                'icon' => 'heroicon-o-globe-alt',
                'color' => 'sky',
                'description' => 'Google AI model for alternative responses.',
                'key_field' => 'gemini_api_key',
                'toggle_field' => 'gemini_enabled',
                'key_placeholder' => 'AIza...',
            ],
            'groq' => [
                'label' => 'Groq',
                'icon' => 'heroicon-o-bolt',
                'color' => 'violet',
                'description' => 'Ultra-fast inference for real-time responses.',
                'key_field' => 'groq_api_key',
                'toggle_field' => 'groq_enabled',
                'key_placeholder' => 'gsk_...',
            ],
            'deepgram' => [
                'label' => 'Deepgram',
                'icon' => 'heroicon-o-language',
                'color' => 'teal',
                'description' => 'Fast free-tier audio transcription (Whisper alternative).',
                'key_field' => 'deepgram_api_key',
                'toggle_field' => 'deepgram_enabled',
                'key_placeholder' => 'Token ...',
            ],
            'elevenlabs' => [
                'label' => 'ElevenLabs',
                'icon' => 'heroicon-o-microphone',
                'color' => 'rose',
                'description' => 'Voice cloning and text-to-speech synthesis.',
                'key_field' => 'elevenlabs_api_key',
                'toggle_field' => 'elevenlabs_enabled',
                'key_placeholder' => 'xi-...',
            ],
            'whisper' => [
                'label' => 'Whisper (Self-hosted)',
                'icon' => 'heroicon-o-signal',
                'color' => 'slate',
                'description' => 'Audio transcription for voice samples.',
                'key_field' => 'whisper_service_url',
                'toggle_field' => null,
                'key_placeholder' => 'http://whisper:9000',
                'is_url' => true,
            ],
        ];
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public function mount(): void
    {
        // TODO: restore password gate after UI verification
        $this->authenticated = true;
        $this->confirmPassword = '';
        $this->testResults = [];
        $this->loadProviderData();
    }

    /**
     * Re-authenticate the admin before showing API keys.
     */
    public function verifyPassword(): void
    {
        $admin = auth('admin')->user();

        if (! $admin || ! Hash::check($this->confirmPassword, $admin->password)) {
            Notification::make()
                ->title('Incorrect password')
                ->body('Please enter your admin password to access the API Vault.')
                ->danger()
                ->send();

            $this->confirmPassword = '';

            return;
        }

        $this->authenticated = true;
        $this->confirmPassword = '';
        $this->loadProviderData();
    }

    /**
     * Load current API settings into the form.
     */
    private function loadProviderData(): void
    {
        $settings = app(SettingStore::class);

        $this->form->fill([
            'anthropic_api_key' => $settings->get('api', 'anthropic_api_key'),
            'anthropic_enabled' => $settings->get('api', 'anthropic_enabled', true),
            'openai_api_key' => $settings->get('api', 'openai_api_key'),
            'openai_enabled' => $settings->get('api', 'openai_enabled', true),
            'elevenlabs_api_key' => $settings->get('api', 'elevenlabs_api_key'),
            'elevenlabs_enabled' => $settings->get('api', 'elevenlabs_enabled', true),
            'elevenlabs_mock_mode' => $settings->get('api', 'elevenlabs_mock_mode', false),
            'gemini_api_key' => $settings->get('api', 'gemini_api_key'),
            'gemini_enabled' => $settings->get('api', 'gemini_enabled', false),
            'groq_api_key' => $settings->get('api', 'groq_api_key'),
            'groq_enabled' => $settings->get('api', 'groq_enabled', false),
            'deepgram_api_key' => $settings->get('api', 'deepgram_api_key'),
            'deepgram_enabled' => $settings->get('api', 'deepgram_enabled', true),
            'transcription_driver' => $settings->get('api', 'transcription_driver', config('voicra.transcription.driver', 'deepgram')),
            'whisper_enabled' => $settings->get('api', 'whisper_enabled', false),
            'whisper_service_url' => $settings->get('api', 'whisper_service_url', config('voicra.whisper.url')),
            'minio_endpoint' => $settings->get('api', 'minio_endpoint'),
            'minio_key' => $settings->get('api', 'minio_key'),
            'minio_secret' => $settings->get('api', 'minio_secret'),
            'minio_bucket' => $settings->get('api', 'minio_bucket'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('AI Service Providers')
                    ->description('Each key is AES-256 encrypted at rest. Toggle controls whether the provider is available for use.')
                    ->icon('heroicon-o-shield-check')
                    ->collapsible()
                    ->columns(3)
                    ->schema([
                        Forms\Components\Fieldset::make('Anthropic')
                            ->schema([
                                Forms\Components\TextInput::make('anthropic_api_key')
                                    ->password()->revealable()
                                    ->label('API Key')
                                    ->placeholder('sk-ant-api03-...'),
                                Forms\Components\Toggle::make('anthropic_enabled')
                                    ->label('Enabled')
                                    ->inline(false),
                            ])->columnSpan(1),

                        Forms\Components\Fieldset::make('OpenAI')
                            ->schema([
                                Forms\Components\TextInput::make('openai_api_key')
                                    ->password()->revealable()
                                    ->label('API Key')
                                    ->placeholder('sk-proj-...'),
                                Forms\Components\Toggle::make('openai_enabled')
                                    ->label('Enabled')
                                    ->inline(false),
                            ])->columnSpan(1),

                        Forms\Components\Fieldset::make('Google Gemini')
                            ->schema([
                                Forms\Components\TextInput::make('gemini_api_key')
                                    ->password()->revealable()
                                    ->label('API Key')
                                    ->placeholder('AIza...'),
                                Forms\Components\Toggle::make('gemini_enabled')
                                    ->label('Enabled')
                                    ->inline(false),
                            ])->columnSpan(1),

                        Forms\Components\Fieldset::make('Groq')
                            ->schema([
                                Forms\Components\TextInput::make('groq_api_key')
                                    ->password()->revealable()
                                    ->label('API Key')
                                    ->placeholder('gsk_...'),
                                Forms\Components\Toggle::make('groq_enabled')
                                    ->label('Enabled')
                                    ->inline(false),
                            ])->columnSpan(1),

                        Forms\Components\Fieldset::make('ElevenLabs')
                            ->schema([
                                Forms\Components\TextInput::make('elevenlabs_api_key')
                                    ->password()->revealable()
                                    ->label('API Key')
                                    ->placeholder('xi-...'),
                                Forms\Components\Toggle::make('elevenlabs_enabled')
                                    ->label('Enabled')
                                    ->inline(false),
                                Forms\Components\Toggle::make('elevenlabs_mock_mode')
                                    ->label('Mock Mode (Free Tier)')
                                    ->helperText('Bypass API and return a mock audio. Useful for testing without paying.')
                                    ->inline(false),
                            ])->columnSpan(1),

                        Forms\Components\Fieldset::make('Deepgram')
                            ->schema([
                                Forms\Components\TextInput::make('deepgram_api_key')
                                    ->password()->revealable()
                                    ->label('API Key')
                                    ->placeholder('Token ...'),
                                Forms\Components\Toggle::make('deepgram_enabled')
                                    ->label('Enabled')
                                    ->inline(false),
                            ])->columnSpan(1),

                        Forms\Components\Fieldset::make('Whisper')
                            ->schema([
                                Forms\Components\TextInput::make('whisper_service_url')
                                    ->url()
                                    ->label('Service URL')
                                    ->placeholder(config('voicra.whisper.url', 'http://whisper:9000')),
                                Forms\Components\Toggle::make('whisper_enabled')
                                    ->label('Enabled')
                                    ->helperText('Off by default. Turn on to use the self-hosted Whisper container. While off, transcription always uses Deepgram.')
                                    ->inline(false),
                            ])->columnSpan(1),
                    ]),

                Forms\Components\Section::make('Transcription Driver')
                    ->description('Choose which speech-to-text backend processes audio. Deepgram is the free cloud option; Whisper is the self-hosted container.')
                    ->icon('heroicon-o-language')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Select::make('transcription_driver')
                            ->label('Active Driver')
                            ->options([
                                'deepgram' => 'Deepgram (free cloud)',
                                'whisper' => 'Whisper (self-hosted)',
                            ])
                            ->default('deepgram')
                            ->native(false)
                            ->helperText('Switch anytime. Takes effect immediately for new transcription jobs.'),
                    ]),

                Forms\Components\Section::make('Object Storage (MinIO / S3)')
                    ->description('Credentials for audio and media file storage.')
                    ->icon('heroicon-o-server-stack')
                    ->collapsible()
                    ->collapsed()
                    ->columns(4)
                    ->schema([
                        Forms\Components\TextInput::make('minio_endpoint')
                            ->label('Endpoint URL')
                            ->placeholder('http://minio:9000'),
                        Forms\Components\TextInput::make('minio_key')
                            ->label('Access Key')
                            ->password()->revealable(),
                        Forms\Components\TextInput::make('minio_secret')
                            ->label('Secret Key')
                            ->password()->revealable(),
                        Forms\Components\TextInput::make('minio_bucket')
                            ->label('Bucket Name')
                            ->placeholder('voicra-media'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Save all API keys to encrypted storage.
     * Skips empty key fields so previously saved keys aren't wiped out
     * when the Filament password field submits null for unchanged values.
     */
    public function save(): void
    {
        $settings = app(SettingStore::class);
        $data = $this->form->getState();

        // Fields that are API keys — only save if a non-empty value is provided
        $keyFields = [
            'anthropic_api_key', 'openai_api_key', 'elevenlabs_api_key',
            'gemini_api_key', 'groq_api_key', 'deepgram_api_key',
            'minio_key', 'minio_secret',
        ];

        // Fields that are always saved (toggles, URLs, etc.)
        $alwaysSaveFields = [
            'anthropic_enabled', 'openai_enabled', 'elevenlabs_enabled', 'elevenlabs_mock_mode',
            'gemini_enabled', 'groq_enabled', 'deepgram_enabled', 'transcription_driver',
            'whisper_enabled', 'whisper_service_url', 'minio_endpoint', 'minio_bucket',
        ];

        foreach ($alwaysSaveFields as $field) {
            if (array_key_exists($field, $data)) {
                $settings->put('api', $field, $data[$field]);
            }
        }

        $keysUpdated = 0;
        foreach ($keyFields as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                $settings->put('api', $field, $data[$field]);
                $keysUpdated++;
            }
        }

        Notification::make()
            ->title('API keys saved securely')
            ->body("All keys are AES-256 encrypted at rest. {$keysUpdated} key(s) updated.")
            ->success()
            ->send();
    }

    /**
     * Test connectivity for a specific provider.
     */
    public function testProvider(string $provider): void
    {
        $settings = app(SettingStore::class);
        $connectivity = app(ApiConnectivityService::class);

        $providerDef = static::providers()[$provider] ?? null;

        if (! $providerDef) {
            return;
        }

        $keyField = $providerDef['key_field'];
        $keyValue = $this->data[$keyField] ?? $settings->get('api', $keyField);

        $extra = [];
        if ($provider === 'whisper') {
            $extra['url'] = $keyValue;
            $keyValue = null;
        }
        if ($provider === 'minio') {
            $extra = [
                'endpoint' => $this->data['minio_endpoint'] ?? $settings->get('api', 'minio_endpoint'),
            ];
            $keyValue = null;
        }

        $result = $connectivity->test($provider, $keyValue, $extra);
        $this->testResults[$provider] = $result;

        $notification = Notification::make()->title($providerDef['label']);

        match ($result['status']) {
            'ok' => $notification->body("Connected successfully ({$result['latency_ms']}ms)")->success(),
            'auth_error' => $notification->body('Authentication failed - check your API key')->danger(),
            'not_configured' => $notification->body('No API key configured')->warning(),
            default => $notification->body($result['detail'])->danger(),
        };

        $notification->send();
    }

    /**
     * Test MinIO/S3 connectivity.
     */
    public function testMinio(): void
    {
        $this->testProvider('minio');
    }

    /**
     * Get provider status data for the view.
     */
    public function getProviderStatus(): array
    {
        $settings = app(SettingStore::class);
        $statuses = [];

        foreach (static::providers() as $slug => $provider) {
            $keyField = $provider['key_field'];
            $toggleField = $provider['toggle_field'];
            $hasKey = $settings->hasKey('api', $keyField);
            $enabled = $toggleField ? (bool) $settings->get('api', $toggleField, false) : true;
            $lastUpdated = $settings->lastUpdated('api', $keyField);
            $rawKey = $settings->get('api', $keyField);
            $masked = $settings->maskKey($rawKey);

            $statuses[$slug] = [
                ...$provider,
                'slug' => $slug,
                'has_key' => $hasKey,
                'enabled' => $enabled,
                'masked' => $masked,
                'last_updated' => $lastUpdated?->diffForHumans(),
                'last_updated_exact' => $lastUpdated?->toDateTimeString(),
                'test_result' => $this->testResults[$slug] ?? null,
            ];
        }

        return $statuses;
    }

    /**
     * Get MinIO status data for the view.
     */
    public function getMinioStatus(): array
    {
        $settings = app(SettingStore::class);

        return [
            'endpoint' => $settings->maskKey($settings->get('api', 'minio_endpoint')),
            'has_endpoint' => $settings->hasKey('api', 'minio_endpoint'),
            'has_key' => $settings->hasKey('api', 'minio_key'),
            'has_secret' => $settings->hasKey('api', 'minio_secret'),
            'bucket' => $settings->get('api', 'minio_bucket', '-'),
            'last_updated' => $settings->lastUpdated('api', 'minio_key')?->diffForHumans(),
            'test_result' => $this->testResults['minio'] ?? null,
        ];
    }
}

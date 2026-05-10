<?php

namespace App\Filament\Admin\Pages;

use App\Jobs\BroadcastAnnouncementJob;
use App\Models\Announcement;
use App\Models\Plan;
use App\Services\Admin\SettingStore;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SystemSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'System Settings';

    protected static ?int $navigationSort = 70;

    protected static string $view = 'filament.admin.pages.system-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->hasRole('Super Admin') ?? false;
    }

    public function mount(): void
    {
        $settings = app(SettingStore::class);

        $this->form->fill([
            'monthly_api_budget_usd' => $settings->get('system', 'monthly_api_budget_usd', 1000),
            'free_conversation_limit' => $settings->get('limits', 'free_conversation_limit', 30),
            'free_persona_limit' => $settings->get('limits', 'free_persona_limit', 1),
            'free_audio_sample_limit' => $settings->get('limits', 'free_audio_sample_limit', 1),
            'remembrance_persona_limit' => $settings->get('limits', 'remembrance_persona_limit', 3),
            'remembrance_audio_sample_limit' => $settings->get('limits', 'remembrance_audio_sample_limit', 10),
            'max_session_length_minutes' => $settings->get('limits', 'max_session_length_minutes', 90),
            'confidence_warning_threshold' => $settings->get('limits', 'confidence_warning_threshold', .55),
            'confidence_critical_threshold' => $settings->get('limits', 'confidence_critical_threshold', .40),
            'voice_clone_minimum_audio_seconds' => $settings->get('limits', 'voice_clone_minimum_audio_seconds', 45),
            'platform_sender_name' => $settings->get('mail', 'platform_sender_name', 'Voicra'),
            'platform_sender_email' => $settings->get('mail', 'platform_sender_email', 'support@voicra.local'),
            'enable_voice_responses' => $settings->get('flags', 'enable_voice_responses', true),
            'enable_new_user_registration' => $settings->get('flags', 'enable_new_user_registration', true),
            'enable_crisis_detection' => $settings->get('flags', 'enable_crisis_detection', true),
            'enable_moderation_auto_flag' => $settings->get('flags', 'enable_moderation_auto_flag', true),
            'maintenance_mode' => $settings->get('flags', 'maintenance_mode', false),
            'maintenance_message' => $settings->get('flags', 'maintenance_message', ''),
            'transcription_engine' => $settings->get('api', 'transcription_engine', 'webspeech'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('API Keys & Providers')
                    ->description('API keys are managed in the dedicated API Vault for maximum security.')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Placeholder::make('api_vault_redirect')
                            ->content('API keys have been moved to the API Vault page, which requires re-authentication and provides encrypted storage, connectivity testing, and full audit logging.')
                            ->extraAttributes(['class' => 'text-sm']),
                        Forms\Components\Placeholder::make('transcription_engine_status')
                            ->label('Transcription Engine Status')
                            ->content(function (Forms\Get $get) {
                                $engine = $get('transcription_engine');
                                $color = $engine === 'whisper' ? '#e2b39b' : '#8fada8'; // rose gold vs sage green
                                $text = $engine === 'whisper' ? 'OpenAI Whisper (Paid)' : 'Web Speech API (Free)';
                                return \Illuminate\Support\HtmlString::make(
                                    "<span style=\"display:inline-block; padding: 4px 12px; border-radius: 9999px; font-weight: 500; font-size: 0.875rem; background-color: {$color}20; color: {$color};\">{$text}</span>"
                                );
                            }),
                        Forms\Components\Select::make('transcription_engine')
                            ->label('Transcription Engine')
                            ->options([
                                'webspeech' => 'Web Speech API (Free Browser-Native)',
                                'whisper' => 'OpenAI Whisper (Paid Container)',
                            ])
                            ->live()
                            ->requiresConfirmation()
                            ->modalHeading('Switch Transcription Engine')
                            ->modalDescription('Switching to Whisper requires the Whisper Docker container to be running and will incur compute costs — confirm?')
                            ->modalSubmitActionLabel('Confirm Change')
                            ->default('webspeech'),
                    ]),
                Forms\Components\Section::make('Platform Limits')
                    ->collapsed()
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('free_conversation_limit')->numeric()->default(30),
                        Forms\Components\TextInput::make('free_persona_limit')->numeric()->default(1),
                        Forms\Components\TextInput::make('free_audio_sample_limit')->numeric()->default(1),
                        Forms\Components\TextInput::make('remembrance_persona_limit')->numeric()->default(3),
                        Forms\Components\TextInput::make('remembrance_audio_sample_limit')->numeric()->default(10),
                        Forms\Components\TextInput::make('max_session_length_minutes')->numeric()->default(90),
                        Forms\Components\TextInput::make('monthly_api_budget_usd')->numeric()->prefix('$')->default(1000),
                        Forms\Components\TextInput::make('confidence_warning_threshold')->numeric()->minValue(0)->maxValue(1)->default(.55),
                        Forms\Components\TextInput::make('confidence_critical_threshold')->numeric()->minValue(0)->maxValue(1)->default(.40),
                        Forms\Components\TextInput::make('voice_clone_minimum_audio_seconds')->numeric()->default(45),
                    ]),
                Forms\Components\Section::make('Email and Notifications')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('platform_sender_name'),
                        Forms\Components\TextInput::make('platform_sender_email')->email(),
                        Forms\Components\Toggle::make('welcome_email_enabled')->default(true),
                        Forms\Components\Toggle::make('payment_failed_email_enabled')->default(true),
                        Forms\Components\Toggle::make('gdpr_deletion_confirmed_email_enabled')->default(true),
                    ]),
                Forms\Components\Section::make('Queue and Background Jobs')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Placeholder::make('queue_status')->content('Horizon queue status is shown in the System Health widget; failed jobs remain available via Laravel Horizon.'),
                    ]),
                Forms\Components\Section::make('Storage')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Placeholder::make('storage_status')->content('Minio statistics and orphan preview hooks are ready for full-stack runtime checks.'),
                    ]),
                Forms\Components\Section::make('Feature Flags')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Forms\Components\Toggle::make('enable_voice_responses'),
                        Forms\Components\Toggle::make('enable_new_user_registration'),
                        Forms\Components\Toggle::make('enable_crisis_detection'),
                        Forms\Components\Toggle::make('enable_moderation_auto_flag'),
                        Forms\Components\Toggle::make('maintenance_mode'),
                        Forms\Components\Textarea::make('maintenance_message')->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Pricing')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Placeholder::make('pricing_hint')->content('Use the seeded plans table for tier configuration. Save and Publish flushes cache.'),
                    ]),
                Forms\Components\Section::make('Announcements')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('announcement_title'),
                        Forms\Components\Select::make('announcement_target')->options([
                            'all' => 'All Users',
                            'free' => 'Free Plan Only',
                            'paid' => 'Remembrance and Eternal',
                            'specific' => 'Specific User IDs',
                        ])->default('all'),
                        Forms\Components\TagsInput::make('announcement_user_ids'),
                        Forms\Components\DateTimePicker::make('announcement_schedule'),
                        Forms\Components\RichEditor::make('announcement_body')->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $settings = app(SettingStore::class);
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            if (str_starts_with($key, 'announcement_')) {
                continue;
            }

            $group = match (true) {
                str_contains($key, 'api_key') || 
                in_array($key, ['anthropic_enabled', 'openai_enabled', 'elevenlabs_enabled', 'gemini_enabled', 'groq_enabled']) || 
                str_starts_with($key, 'minio_') || 
                $key === 'whisper_service_url' ||
                $key === 'transcription_engine' => 'api',
                
                str_contains($key, 'email') || str_contains($key, 'sender') => 'mail',
                
                str_starts_with($key, 'enable_') || $key === 'maintenance_mode' || $key === 'maintenance_message' => 'flags',
                
                default => 'limits',
            };

            $settings->put($group, $key, $value);
        }

        if (! empty($data['announcement_title']) && ! empty($data['announcement_body'])) {
            $announcement = Announcement::create([
                'admin_user_id' => auth('admin')->id(),
                'target_audience' => $data['announcement_target'] ?? 'all',
                'target_user_ids' => $data['announcement_user_ids'] ?? null,
                'title' => $data['announcement_title'],
                'body' => $data['announcement_body'],
                'scheduled_for' => $data['announcement_schedule'] ?? null,
            ]);

            BroadcastAnnouncementJob::dispatch($announcement);
        }

        Cache::flush();

        Notification::make()->title('System settings saved')->success()->send();
    }
}

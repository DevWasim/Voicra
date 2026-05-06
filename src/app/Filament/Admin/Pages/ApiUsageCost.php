<?php

namespace App\Filament\Admin\Pages;

use App\Services\Admin\SettingStore;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApiUsageCost extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'API Usage';

    protected static ?int $navigationSort = 60;

    protected static string $view = 'filament.admin.pages.api-usage-cost';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'from' => now()->startOfMonth()->toDateString(),
            'until' => now()->endOfMonth()->toDateString(),
        ]);
    }

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('analytics.view') ?? false;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DatePicker::make('from')->required()->live(),
                Forms\Components\DatePicker::make('until')->required()->live(),
            ])
            ->columns(2)
            ->statePath('data');
    }

    public function summary(): array
    {
        $from = Carbon::parse($this->data['from'] ?? now()->startOfMonth());
        $until = Carbon::parse($this->data['until'] ?? now()->endOfMonth())->endOfDay();

        if (! Schema::hasTable('api_usage_logs')) {
            return [];
        }

        return DB::table('api_usage_logs')
            ->whereBetween('created_at', [$from, $until])
            ->selectRaw("
                service,
                count(*) as requests,
                coalesce(sum(input_tokens), 0) as input_tokens,
                coalesce(sum(output_tokens), 0) as output_tokens,
                coalesce(sum(characters_synthesized), 0) as characters,
                coalesce(sum(audio_seconds), 0) as audio_seconds,
                coalesce(sum(estimated_cost_usd), 0) as cost
            ")
            ->groupBy('service')
            ->get()
            ->keyBy('service')
            ->toArray();
    }

    public function totalCost(): float
    {
        return collect($this->summary())->sum('cost');
    }

    public function budget(): float
    {
        return (float) app(SettingStore::class)->get('system', 'monthly_api_budget_usd', 1000);
    }

    public function topUsers()
    {
        if (! Schema::hasTable('api_usage_logs')) {
            return collect();
        }

        return DB::table('api_usage_logs')
            ->join('users', 'users.id', '=', 'api_usage_logs.user_id')
            ->selectRaw('users.name, users.email, users.subscription_tier, sum(input_tokens + output_tokens) as tokens, sum(estimated_cost_usd) as cost')
            ->where('service', 'claude')
            ->groupBy('users.id', 'users.name', 'users.email', 'users.subscription_tier')
            ->orderByDesc('cost')
            ->limit(20)
            ->get();
    }
}

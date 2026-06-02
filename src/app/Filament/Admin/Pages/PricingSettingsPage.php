<?php

namespace App\Filament\Admin\Pages;

use App\Models\PricingSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class PricingSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationGroup = 'System';
    protected static ?int $navigationSort = 11;
    protected static string $view = 'filament.admin.pages.pricing-settings-page';
    protected static ?string $title = 'Pricing Settings';
    protected static ?string $slug = 'pricing-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $setting = PricingSetting::firstOrCreate(['id' => 1], [
            'show_annual_toggle' => true,
            'default_period' => 'monthly',
            'section_heading' => 'Simple, transparent pricing',
        ]);

        $this->form->fill($setting->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Toggle::make('show_annual_toggle')
                    ->label('Show Annual Toggle')
                    ->default(true),
                Select::make('default_period')
                    ->label('Default Period')
                    ->options([
                        'monthly' => 'Monthly',
                        'annual' => 'Annual',
                    ])
                    ->default('monthly'),
                TextInput::make('section_heading')
                    ->label('Section Heading')
                    ->maxLength(255),
            ])
            ->statePath('data');
    }

    public function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Settings')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $setting = PricingSetting::firstOrCreate(['id' => 1]);
        $setting->update($data);

        Notification::make()
            ->success()
            ->title('Settings saved successfully.')
            ->send();
    }
}

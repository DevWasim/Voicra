<?php

namespace App\Providers\Filament;

use Althinect\FilamentSpatieRolesPermissions\FilamentSpatieRolesPermissionsPlugin;
use App\Filament\Admin\Pages\ApiUsageCost;
use App\Filament\Admin\Pages\ApiVault;
use App\Filament\Admin\Pages\CrisisIntervention;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Pages\SystemSettings;
use App\Filament\Admin\Pages\Auth\Login;
use App\Filament\Admin\Widgets\SystemHealthWidget;
use App\Filament\Admin\Widgets\VoicraStatsOverview;
use App\Http\Middleware\VoicraAdminCsp;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Support\HtmlString;
use Filament\View\PanelsRenderHook;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('voicra-admin')
            ->path('voicra-admin')
            ->brandName('Voicra')
            ->brandLogo(fn () => view('filament.admin.components.wordmark'))
            ->favicon(asset('favicon.ico'))
            ->login(Login::class)
            ->authGuard('admin')
            ->font('Outfit')
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::hex('#465fff'),
                'gray' => Color::hex('#475467'),
                'success' => Color::hex('#12b76a'),
                'danger' => Color::hex('#f04438'),
                'warning' => Color::hex('#f79009'),
                'info' => Color::hex('#0ba5ec'),
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->pages([
                Dashboard::class,
                CrisisIntervention::class,
                ApiVault::class,
                ApiUsageCost::class,
                SystemSettings::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\\Filament\\Admin\\Widgets')
            ->widgets([
                VoicraStatsOverview::class,
                SystemHealthWidget::class,
            ])
            ->navigationGroups([
                NavigationGroup::make('Safety'),
                NavigationGroup::make('People'),
                NavigationGroup::make('Revenue'),
                NavigationGroup::make('System'),
                NavigationGroup::make('Compliance'),
                NavigationGroup::make('Content'),
            ])
            ->plugin(FilamentSpatieRolesPermissionsPlugin::make())
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                VoicraAdminCsp::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn () => '<meta name="color-scheme" content="dark"><script>!function(){document.documentElement.classList.add("dark");try{localStorage.setItem("filamentDarkMode","dark")}catch(e){}}();</script><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">'
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => '<style>' . file_get_contents(resource_path('css/voicra-admin-overrides.css')) . '</style>'
            );
    }
}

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
            ->darkMode(false)
            ->font('Ubuntu Sans')
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
                'success' => Color::Emerald,
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'info' => Color::Sky,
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
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="/css/admin-fix.css?v=7">'
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::SCRIPTS_AFTER,
                fn (): string => '<script src="/js/admin-fix.js?v=7" defer></script>'
            );
    }
}

<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Widgets\BackOfficeHeroWidget;
use App\Filament\Widgets\CreditOverviewWidget;
use App\Filament\Widgets\JournalOverviewWidget;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Filament panel provider for the core banking Back-Office interface.
 */
class AdminPanelProvider extends PanelProvider
{
    /**
     * Configure the admin panel, authentication, and module discovery.
     */
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Instrument Sans')
            ->brandName('BIS Core')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.svg'))
            ->login(Login::class)
            ->darkMode(false)
            ->themeSwitcher(false)
            ->defaultThemeMode(ThemeMode::Light)
            ->colors([
                'primary' => [
                    50 => '#f4f5f7',
                    100 => '#e8eaee',
                    200 => '#d2d7df',
                    300 => '#aeb7c4',
                    400 => '#7f8b9c',
                    500 => '#3d4757',
                    600 => '#0b0f19',
                    700 => '#0b0f19',
                    800 => '#080c14',
                    900 => '#05080e',
                    950 => '#030509',
                ],
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                'CIS',
                'LNS',
                'GLS',
                'Laporan',
                'Administrasi',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                BackOfficeHeroWidget::class,
                CreditOverviewWidget::class,
                JournalOverviewWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

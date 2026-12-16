<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Modules\Cms\Services\SiteSettingsService;
use App\Modules\Identity\Http\Middleware\EnsureActiveUser;
use App\Modules\Media\Services\ResponsiveImageService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Precious Pakistan Admin')
            ->brandLogo(function (): ?string {
                try {
                    $raw = app(SiteSettingsService::class)->allPublic()['brand_logo_url'] ?? null;

                    return ResponsiveImageService::resolveUrl(is_string($raw) ? $raw : null);
                } catch (\Throwable) {
                    return null;
                }
            })
            ->brandLogoHeight('2.5rem')
            ->login()
            ->colors([
                'primary' => Color::hex('#284830'),
                'warning' => Color::hex('#d9860c'),
                'gray' => Color::Stone,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16.5rem')
            ->collapsedSidebarWidth('4.5rem')
            ->maxContentWidth(Width::Full)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchDebounce('350ms')
            ->unsavedChangesAlerts()
            ->navigationGroups([
                NavigationGroup::make('Bookings & CRM')->collapsible(),
                NavigationGroup::make('Catalog & Fleet')->collapsible(),
                NavigationGroup::make('Website & SEO')->collapsible(),
                NavigationGroup::make('Locations')->collapsed(),
                NavigationGroup::make('System & Access')->collapsed(),
            ])
            ->userMenuItems([
                'live_site' => MenuItem::make()
                    ->label('View Live Website')
                    ->url('/')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->openUrlInNewTab(),
            ])
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.partials.topbar-live-site-link'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                EnsureActiveUser::class,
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

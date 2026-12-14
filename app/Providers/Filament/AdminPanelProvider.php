<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Members\MemberResource;
use Filament\Auth\Pages\EditProfile;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\Navigation\NavigationItem;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Support\Facades\Blade;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')

            ->favicon(asset('images/PSA_LOGO.png'))
            ->brandName('PSA Membership System')
            ->topNavigation()
            ->assets([
                Js::make('navigation-hover', resource_path('js/filament/admin/navigation-hover.js')),
            ])

            ->navigationGroups([
                'Membership',
                'Payments',
                'Continuing Medical Education',
                'Printing',
                'Reports',
                'Administration',
            ])

            ->navigationItems([
                NavigationItem::make('Create Member')
                    ->url(fn (): string => MemberResource::getUrl('create'))
                    ->icon('heroicon-o-user-plus')
                    ->group('Membership')
                    ->sort(1)
                    ->visible(fn (): bool => auth()->user()?->can('members_create') ?? false),
            ])

            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn () => view('filament.components.database-name')
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn () => view('filament.components.member-search-popover')
            )


            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('components.global-loader')
            )

            ->viteTheme('resources/css/filament/admin/theme.css')

            ->login(\App\Filament\Auth\Login::class)
            ->profile(EditProfile::class)

            ->colors([
                'primary' => Color::Blue,
                'secondary' => Color::Green,
            ])

            ->discoverResources(
                in: app_path('Filament/Resources'),
                for: 'App\\Filament\\Resources',
            )

            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\\Filament\\Pages',
            )

            ->pages([
                Dashboard::class,
            ])

            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\\Filament\\Widgets',
            )

            ->widgets([
                \App\Filament\Widgets\DashboardWelcome::class,
                \App\Filament\Widgets\DashboardStats::class,
                \App\Filament\Widgets\AnnualDuesChart::class,
                \App\Filament\Widgets\RecentCmeDelegates::class,
                \App\Filament\Widgets\RecentPayments::class,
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
            ])

            ->globalSearch(false)

            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => Blade::render('<x-loading-overlay />')
            );
    }
}

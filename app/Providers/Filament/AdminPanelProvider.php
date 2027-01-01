<?php

namespace App\Providers\Filament;

use App\Filament\Pages\AdminDashboard;
use App\Http\Middleware\EnsureHrmPasswordChanged;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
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
            ->brandName('Madrasa Ifaa Islaamaa')
            ->brandLogo(asset('images/logo.jpg'))
            ->brandLogoHeight('2.75rem')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarWidth('15rem')
            ->sidebarCollapsibleOnDesktop()
            ->collapsedSidebarWidth('4.25rem')
            ->login()
            ->databaseNotifications()

            ->colors([

                'primary' => Color::hex('#172b4d'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')

            ->navigationItems([
                NavigationItem::make('Inventory & Stock Management')->icon('heroicon-o-rectangle-stack')->group('Resource Management')->sort(2),
                NavigationItem::make('Procurement Management')->icon('heroicon-o-shopping-cart')->group('Resource Management')->sort(3),
                NavigationItem::make('Maintenance Management')->icon('heroicon-o-wrench-screwdriver')->group('Resource Management')->sort(4),
                NavigationItem::make('Store & Distribution Management')->icon('heroicon-o-building-storefront')->group('Resource Management')->sort(5),

                // Payroll Management sidebar parent
                NavigationItem::make('Payroll Management')
                    ->key('Payroll Management')
                    ->group('Human Resource Management')
                    ->icon('heroicon-o-banknotes')
                    ->sort(0)
                    ->visible(fn () => collect([
                        'ViewAny:HrmPayrollBudget',
                        'ViewAny:HrmSalaryStructure',
                        'ViewAny:HrmSalaryGrade',
                        'ViewAny:HrmSalaryComponent',
                        'ViewAny:HrmEmployeeSalaryStructure',
                        'ViewAny:HrmEmployeeSalaryAllocation',
                    ])->contains(fn ($permission) => auth()->user()?->can($permission))),

                NavigationItem::make('Payroll Operations Workspace')
                    ->key(\App\Filament\Pages\Hrm\PayrollManagement::class)
                    ->group('Human Resource Management')
                    ->parentItem('Payroll Management')
                    ->icon('heroicon-o-chart-bar')
                    ->sort(1)
                    ->url(fn () => \App\Filament\Pages\Hrm\PayrollManagement::getUrl())
                    ->visible(fn () => \App\Filament\Pages\Hrm\PayrollManagement::canAccess()),

                // Consolidated Salary & Compensation Management page
                NavigationItem::make('Salary & Compensation Management')
                    ->key(\App\Filament\Pages\Hrm\SalaryCompensationManagement::class)
                    ->group('Human Resource Management')
                    ->parentItem('Payroll Management')
                    ->icon('heroicon-o-banknotes')
                    ->sort(2)
                    ->url(fn () => \App\Filament\Pages\Hrm\SalaryCompensationManagement::getUrl())
                    ->visible(fn () => \App\Filament\Pages\Hrm\SalaryCompensationManagement::canAccess()),

            ])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                AdminDashboard::class,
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
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('Administration')
                    ->navigationLabel('Roles & permissions'),
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureHrmPasswordChanged::class,
            ]);
    }
}

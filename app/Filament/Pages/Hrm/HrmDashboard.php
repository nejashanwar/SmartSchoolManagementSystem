<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\DashboardAlertsTab;
use App\Livewire\Hrm\DashboardEventsTab;
use App\Livewire\Hrm\DashboardOverviewTab;
use App\Livewire\Hrm\DashboardQuickActionsTab;
use App\Livewire\Hrm\DashboardWorkforceTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class HrmDashboard extends HrmTabbedPage
{
    protected static ?string $slug = 'hrm/dashboard';

    protected static ?string $navigationLabel = 'HR Dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 1;

    protected static function pagePermission(): string
    {
        return 'ViewAny:HrmDashboard';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'overview' => static::tab('Overview', 'School workforce and HR activity at a glance.'),
            'workforce-summary' => static::tab('Workforce Summary', 'Employee totals and workforce distribution.'),
            'hr-alerts' => static::tab('HR Alerts', 'Items that need HR attention.'),
            'upcoming-events' => static::tab('Upcoming Events', 'Upcoming employee and HR events.'),
            'quick-actions' => static::tab('Quick Actions', 'Shortcuts to common HR workflows.'),
        ];
    }

    protected static function tabPermission(string $key): string
    {
        return 'View:'.match ($key) {
            'overview' => 'HrmDashboardTab.Overview',
            'workforce-summary' => 'HrmDashboardTab.Workforce-summary',
            'hr-alerts' => 'HrmDashboardTab.Hr-alerts',
            'upcoming-events' => 'HrmDashboardTab.Upcoming-events',
            'quick-actions' => 'HrmDashboardTab.Quick-actions',
            default => 'HrmDashboardTab',
        };
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'overview' => DashboardOverviewTab::class,
            'workforce-summary' => DashboardWorkforceTab::class,
            'hr-alerts' => DashboardAlertsTab::class,
            'upcoming-events' => DashboardEventsTab::class,
            'quick-actions' => DashboardQuickActionsTab::class,
            default => null,
        };
    }
}

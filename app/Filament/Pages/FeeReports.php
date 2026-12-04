<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use BackedEnum;

class FeeReports extends Page
{
    protected static ?string $slug = 'fee-reports-menu';

    protected string $view = 'filament.pages.fee-reports';

    protected static string|UnitEnum|null $navigationGroup = 'Fee Management';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:FeePayment')
            || auth()->user()?->can('View:FeePayment');
    }

    public function mount(): void
    {
        $this->redirect(route('admin.fee-reports'));
    }
}

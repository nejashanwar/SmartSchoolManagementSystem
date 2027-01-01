<?php

namespace App\Filament\Clusters\PayrollManagement;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PayrollManagementCluster extends Cluster
{
    protected static ?string $slug = 'payroll-management';

    protected static ?string $navigationLabel = 'Payroll Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Human Resource Management';

    protected static ?int $navigationSort = 0;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}

<?php
namespace App\Filament\Resources\StockBalances;

use App\Filament\Resources\StockBalances\Pages\ListStockBalances;
use App\Filament\Resources\StockBalances\Pages\ViewStockBalance;
use App\Filament\Resources\StockBalances\Schemas\StockBalanceInfolist;
use App\Filament\Resources\StockBalances\Tables\StockBalancesTable;
use App\Models\StockBalance;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class StockBalanceResource extends Resource
{
    protected static ?string $model = StockBalance::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static string|UnitEnum|null $navigationGroup = 'Resource Management';

    protected static ?string $navigationParentItem = 'Inventory & Stock Management';
    protected static ?string $navigationLabel = 'Stock Balance';
    protected static ?string $modelLabel = 'Stock Balance';
    protected static ?string $pluralModelLabel = 'Stock Balances';
    protected static ?int $navigationSort = 5;

    public static function infolist(Schema $schema): Schema
    {
        return StockBalanceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockBalancesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockBalances::route('/'),
            'view' => ViewStockBalance::route('/{record}'),
        ];
    }
}

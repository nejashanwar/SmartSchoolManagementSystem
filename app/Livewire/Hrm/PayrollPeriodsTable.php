<?php

namespace App\Livewire\Hrm;

use App\Models\HrmPayrollPeriod;
use Filament\Tables\Table;
use Filament\Tables\TableComponent;
use Filament\Tables\Columns\TextColumn;

class PayrollPeriodsTable extends TableComponent
{
    public function table(Table $table): Table
    {
        return $table
            ->query(
                HrmPayrollPeriod::query()
                    ->with('budget')
                    ->orderByDesc('starts_on')
            )
            ->columns([
                TextColumn::make('code')
                    ->label('Period Code')
                    ->searchable(),

                TextColumn::make('name')
                    ->label('Period Name')
                    ->searchable(),

                TextColumn::make('starts_on')
                    ->label('Start Date')
                    ->date(),

                TextColumn::make('ends_on')
                    ->label('End Date')
                    ->date(),

                TextColumn::make('budget.status')
                    ->label('Budget Status')
                    ->placeholder('Not assigned'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->defaultSort('starts_on', 'desc')
            ->paginated([10, 25, 50]);
    }
}

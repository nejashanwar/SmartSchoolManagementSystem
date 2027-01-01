<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class HrmSalaryGradesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('minimum_salary')->money('ETB')->sortable(),
                TextColumn::make('maximum_salary')->money('ETB')->placeholder('No maximum'),
                TextColumn::make('currency')->badge(),
                IconColumn::make('is_active')->boolean()->label('Active'),
                TextColumn::make('structures_count')
                    ->counts('structures')
                    ->label('Structures'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active Status'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('code')
            ->striped()
            ->paginated([10, 25, 50]);
    }
}

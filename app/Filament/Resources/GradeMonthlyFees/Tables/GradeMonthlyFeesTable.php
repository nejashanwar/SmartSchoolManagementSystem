<?php

namespace App\Filament\Resources\GradeMonthlyFees\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;

class GradeMonthlyFeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('effective_from', 'desc')
            ->columns([
                TextColumn::make('grade.name')
                    ->label('Grade')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('academicYear.name')
                    ->label('Academic Year')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('monthly_amount')
                    ->label('Monthly Amount')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' ETB')
                    ->sortable(),

                TextColumn::make('effective_from')
                    ->label('Effective From')
                    ->date()
                    ->sortable(),

                TextColumn::make('effective_until')
                    ->label('Effective Until')
                    ->date()
                    ->placeholder('Until changed'),

                TextColumn::make('creator.name')
                    ->label('Configured By')
                    ->placeholder('System'),
            ])
            ->filters([
                SelectFilter::make('grade')
                    ->relationship('grade', 'name')
                    ->label('Grade'),

                SelectFilter::make('academicYear')
                    ->relationship('academicYear', 'name')
                    ->label('Academic Year'),
            ])
            ->recordActions([
            ViewAction::make(),
                EditAction::make(),

            ])
            ->toolbarActions([]);
    }
}

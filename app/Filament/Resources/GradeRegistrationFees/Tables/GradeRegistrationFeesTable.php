<?php

namespace App\Filament\Resources\GradeRegistrationFees\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GradeRegistrationFeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('grade.name')->label('Grade')->sortable()->searchable(),
                TextColumn::make('academicYear.name')->label('Academic Year')->sortable()->searchable(),
                TextColumn::make('amount')->label('Registration Fee')->numeric(decimalPlaces: 2)->suffix(' ETB')->sortable(),
                TextColumn::make('creator.name')->label('Configured By')->placeholder('System'),
                TextColumn::make('created_at')->label('Configured At')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('grade')->relationship('grade', 'name'),
                SelectFilter::make('academicYear')->relationship('academicYear', 'name')->label('Academic Year'),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}

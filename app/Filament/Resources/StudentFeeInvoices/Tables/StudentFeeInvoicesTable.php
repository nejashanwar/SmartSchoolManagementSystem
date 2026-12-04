<?php

namespace App\Filament\Resources\StudentFeeInvoices\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StudentFeeInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['student', 'grade', 'academicYear'])
                ->withSum('payments', 'amount'))
            ->defaultSort('billing_month', 'desc')
            ->columns([
                TextColumn::make('student.full_name')->label('Student')->searchable()->sortable(),
                TextColumn::make('student.admission_number')->label('Admission No.')->searchable(),
                TextColumn::make('grade.name')->label('Grade')->sortable(),
                TextColumn::make('academicYear.name')->label('Academic Year')->sortable(),
                TextColumn::make('billing_month')->label('Billing Month')->date('F Y')->sortable(),
                TextColumn::make('registration_fee_amount')->label('Registration')->numeric(decimalPlaces: 2)->suffix(' ETB'),
                TextColumn::make('fee_amount')->label('Monthly Fee')->numeric(decimalPlaces: 2)->suffix(' ETB'),
                TextColumn::make('credit_applied')->label('Credit Used')->numeric(decimalPlaces: 2)->suffix(' ETB'),
                TextColumn::make('payable_amount')->label('Payable')->numeric(decimalPlaces: 2)->suffix(' ETB')->sortable(),
                TextColumn::make('payments_sum_amount')->label('Paid')->numeric(decimalPlaces: 2)->suffix(' ETB')->default(0),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'paid' => 'success',
                    'partial' => 'warning',
                    default => 'danger',
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'unpaid' => 'Unpaid',
                    'partial' => 'Partial',
                    'paid' => 'Paid',
                ]),
                SelectFilter::make('academic_year_id')
                    ->relationship('academicYear', 'name')
                    ->label('Academic Year'),
                SelectFilter::make('grade_id')
                    ->relationship('grade', 'name')
                    ->label('Grade'),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}

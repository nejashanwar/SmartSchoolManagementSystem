<?php

namespace App\Filament\Resources\StudentFeeInvoices\Schemas;

use App\Models\StudentAcademicEnrollment;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class StudentFeeInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('enrollment_id')
                ->label('Student Academic Enrollment')
                ->options(fn () => StudentAcademicEnrollment::query()
                    ->with(['student', 'grade', 'academicYear'])
                    ->whereNotIn('status', [
                        StudentAcademicEnrollment::STATUS_PENDING,
                        StudentAcademicEnrollment::STATUS_REJECTED,
                    ])
                    ->get()
                    ->mapWithKeys(fn ($enrollment) => [
                        $enrollment->id => $enrollment->student->full_name
                            .' | '.$enrollment->grade->name
                            .' | '.$enrollment->academicYear->name
                            .' | '.$enrollment->status,
                    ]))
                ->searchable()
                ->required(),

            DatePicker::make('billing_month')
                ->label('Billing Month')
                ->native(false)
                ->displayFormat('F Y')
                ->required()
                ->default(now()->startOfMonth())
                ->helperText('Choose any date in the month. The system uses the first day of that month.'),
        ]);
    }
}

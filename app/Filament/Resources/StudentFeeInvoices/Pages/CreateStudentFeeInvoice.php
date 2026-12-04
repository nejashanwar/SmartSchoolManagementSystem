<?php

namespace App\Filament\Resources\StudentFeeInvoices\Pages;

use App\Filament\Resources\StudentFeeInvoices\StudentFeeInvoiceResource;
use App\Models\StudentAcademicEnrollment;
use App\Services\GenerateStudentMonthlyInvoice;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateStudentFeeInvoice extends CreateRecord
{
    protected static string $resource = StudentFeeInvoiceResource::class;
    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $enrollment = StudentAcademicEnrollment::query()
            ->findOrFail($data['enrollment_id']);

        $month = Carbon::parse($data['billing_month'])->startOfMonth()->toDateString();

        return app(GenerateStudentMonthlyInvoice::class)->handle($enrollment, $month);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

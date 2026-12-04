<?php

namespace App\Filament\Resources\FeePayments\Pages;

use App\Filament\Resources\FeePayments\FeePaymentResource;
use App\Models\StudentFeeInvoice;
use App\Services\RecordStudentFeePayment;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFeePayment extends CreateRecord
{
    protected static string $resource = FeePaymentResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $invoice = StudentFeeInvoice::query()
            ->findOrFail($data['student_fee_invoice_id']);

        return app(RecordStudentFeePayment::class)->handle($invoice, [
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'paid_at' => $data['paid_at'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.fee-payments.receipt', [
            'feePayment' => $this->getRecord()->getKey(),
        ]);
    }
}

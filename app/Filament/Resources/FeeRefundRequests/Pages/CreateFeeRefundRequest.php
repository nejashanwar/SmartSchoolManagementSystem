<?php

namespace App\Filament\Resources\FeeRefundRequests\Pages;

use App\Filament\Resources\FeeRefundRequests\FeeRefundRequestResource;
use App\Models\FeePayment;
use App\Models\StudentFeeCredit;
use App\Models\User;
use App\Services\FeeRefundService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateFeeRefundRequest extends CreateRecord
{
    protected static string $resource = FeeRefundRequestResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            abort(403);
        }

        $service = app(FeeRefundService::class);
        $amount = $data['amount'];
        $reason = $data['reason'];

        if (($data['refund_type'] ?? null) === 'original_payment') {
            if (empty($data['fee_payment_id'])) {
                throw ValidationException::withMessages([
                    'fee_payment_id' => 'Select the original fee payment.',
                ]);
            }

            return $service->requestPaymentRefund(
                FeePayment::query()->findOrFail($data['fee_payment_id']),
                $actor,
                $amount,
                $reason,
            );
        }

        if (($data['refund_type'] ?? null) === 'student_credit') {
            if (empty($data['student_fee_credit_id'])) {
                throw ValidationException::withMessages([
                    'student_fee_credit_id' => 'Select the student credit.',
                ]);
            }

            return $service->requestCreditRefund(
                StudentFeeCredit::query()->findOrFail($data['student_fee_credit_id']),
                $actor,
                $amount,
                $reason,
            );
        }

        throw ValidationException::withMessages([
            'refund_type' => 'Select a valid refund type.',
        ]);
    }
}

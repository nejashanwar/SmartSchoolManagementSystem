<?php

namespace App\Services;

use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollPayment;
use App\Models\HrmPayrollPaymentReversal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPayrollPaymentService
{
    public function requestPayment(HrmPayrollItem $item, array $data): HrmPayrollPayment
    {
        return app(HrmPayrollService::class)->createEmployeePayment($item, $data);
    }

    public function updateStatus(
        HrmPayrollPayment $payment,
        string $status,
        array $data = []
    ): HrmPayrollPayment {
        if ($status === 'confirmed') {
            if (! empty($data['provider_reference'])) {
                $payment->forceFill([
                    'provider_reference' => $data['provider_reference'],
                ])->save();
            }

            return app(HrmPayrollService::class)->confirmEmployeePayment($payment);
        }

        if ($status === 'failed') {
            return app(HrmPayrollService::class)->failEmployeePayment(
                $payment,
                (string) ($data['failure_reason'] ?? '')
            );
        }

        if (! in_array($status, ['processing', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'status' => __('Choose a valid payroll payment status.'),
            ]);
        }

        Gate::authorize('Process:HrmPayrollPayment');

        return DB::transaction(function () use ($payment, $status, $data): HrmPayrollPayment {
            $record = HrmPayrollPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->getKey());

            if (! in_array($record->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'payment' => __('Only pending or processing payments can be updated.'),
                ]);
            }

            $record->forceFill([
                'status' => $status,
                'notes' => $data['notes'] ?? $record->notes,
            ])->save();

            return $record->fresh();
        }, attempts: 3);
    }

    public function reverse(
        HrmPayrollPayment $payment,
        string $reason
    ): HrmPayrollPaymentReversal {
        return app(HrmPayrollService::class)->requestPaymentReversal(
            $payment,
            ['amount' => $payment->amount, 'reason' => $reason]
        );
    }

    public function outstanding(HrmPayrollItem $item): float
    {
        $confirmed = (float) $item->payments()
            ->whereIn('status', ['confirmed', 'reversed'])
            ->sum('amount');

        $reversed = (float) HrmPayrollPaymentReversal::query()
            ->whereHas('payment', fn ($query) => $query->where('payroll_item_id', $item->getKey()))
            ->where('status', 'posted')
            ->sum('amount');

        return round(max(0, (float) $item->net_salary - max(0, $confirmed - $reversed)), 2);
    }
}

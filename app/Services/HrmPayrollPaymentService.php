<?php

namespace App\Services;

use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollPayment;
use App\Models\HrmPayrollRun;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPayrollPaymentService
{
    public function requestPayment(HrmPayrollItem $item, array $data): HrmPayrollPayment
    {
        Gate::authorize('Process:HrmPayrollPayment');

        return DB::transaction(function () use ($item, $data): HrmPayrollPayment {
            $item = HrmPayrollItem::query()->with('payments', 'run')->lockForUpdate()->findOrFail($item->getKey());
            $run = HrmPayrollRun::query()->with('journalEntry')->findOrFail($item->payroll_run_id);
            if (! $run->journalEntry || $run->journalEntry->status !== JournalEntry::STATUS_POSTED) {
                throw ValidationException::withMessages(['payment' => __('The Finance payroll journal must be posted before salary payments can be requested.')]);
            }
            $amount = round((float) $data['amount'], 2);
            $outstanding = $this->outstanding($item);
            if ($amount <= 0 || $amount > $outstanding) {
                throw ValidationException::withMessages(['amount' => __('Payment amount must be positive and cannot exceed outstanding salary.')]);
            }
            $payment = $item->payments()->create([
                'reference_number' => $data['reference_number'], 'idempotency_key' => $data['idempotency_key'],
                'payment_date' => $data['payment_date'] ?? null, 'amount' => $amount,
                'payment_method' => $data['payment_method'], 'status' => $data['status'] ?? 'pending',
                'provider_reference' => $data['provider_reference'] ?? null, 'failure_reason' => $data['failure_reason'] ?? null,
                'notes' => $data['notes'] ?? null, 'created_by' => auth()->id(),
            ]);
            if ($payment->status === 'confirmed') {
                $this->confirmRecord($payment, $item, $data);
            }
            $this->syncItemStatus($item);
            app(HrmAuditService::class)->record('payroll.payment_requested', $payment, [], ['payroll_item_id' => $item->getKey(), 'amount' => $amount, 'status' => $payment->status]);

            return $payment;
        }, attempts: 3);
    }

    public function updateStatus(HrmPayrollPayment $payment, string $status, array $data = []): HrmPayrollPayment
    {
        Gate::authorize($status === 'confirmed' ? 'Confirm:HrmPayrollPayment' : 'Process:HrmPayrollPayment');

        return DB::transaction(function () use ($payment, $status, $data): HrmPayrollPayment {
            $payment = HrmPayrollPayment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $item = HrmPayrollItem::query()->with('payments')->lockForUpdate()->findOrFail($payment->payroll_item_id);
            if (! in_array($payment->status, ['pending', 'processing', 'on_hold'], true)) {
                throw ValidationException::withMessages(['payment' => __('Only pending, processing or held payments can change status.')]);
            }
            if (! in_array($status, ['processing', 'confirmed', 'failed', 'on_hold', 'cancelled'], true)) {
                throw ValidationException::withMessages(['status' => __('Choose a valid payment status.')]);
            }
            if ($status === 'failed' && blank(trim((string) ($data['failure_reason'] ?? '')))) {
                throw ValidationException::withMessages(['failure_reason' => __('A failure reason is required.')]);
            }
            $beforeStatus = $payment->status;
            if ($status === 'confirmed') {
                $this->confirmRecord($payment, $item, $data);
            } else {
                $payment->forceFill(['status' => $status, 'failure_reason' => $status === 'failed' ? ($data['failure_reason'] ?? null) : null,
                    'notes' => $data['notes'] ?? $payment->notes])->save();
            }
            $this->syncItemStatus($item);
            app(HrmAuditService::class)->record('payroll.payment.'.$status, $payment, ['status' => $beforeStatus], ['status' => $status, 'amount' => $payment->amount]);

            return $payment;
        }, attempts: 3);
    }

    public function reverse(HrmPayrollPayment $payment, string $reason): HrmPayrollPayment
    {
        Gate::authorize('Reverse:HrmPayrollPayment');

        return DB::transaction(function () use ($payment, $reason): HrmPayrollPayment {
            $payment = HrmPayrollPayment::query()->lockForUpdate()->findOrFail($payment->getKey());
            if ($payment->status !== 'confirmed') {
                throw ValidationException::withMessages(['payment' => __('Only confirmed salary payments can be reversed.')]);
            }
            if (HrmPayrollPayment::query()->where('original_payment_id', $payment->getKey())->where('status', 'reversed')->exists()) {
                throw ValidationException::withMessages(['payment' => __('This payment has already been reversed.')]);
            }
            if (blank(trim($reason))) {
                throw ValidationException::withMessages(['reason' => __('A reason is required to reverse a confirmed payment.')]);
            }
            $reversal = HrmPayrollPayment::query()->create([
                'payroll_item_id' => $payment->payroll_item_id, 'original_payment_id' => $payment->getKey(),
                'reference_number' => 'REV-'.$payment->reference_number, 'idempotency_key' => 'REV-'.$payment->idempotency_key,
                'payment_date' => today(), 'amount' => $payment->amount, 'payment_method' => $payment->payment_method,
                'status' => 'reversed', 'created_by' => auth()->id(), 'reversed_by' => auth()->id(),
                'reversed_at' => now(), 'reversal_reason' => trim($reason),
            ]);
            $item = HrmPayrollItem::query()->with('payments')->findOrFail($payment->payroll_item_id);
            $this->syncItemStatus($item);
            app(HrmAuditService::class)->record('payroll.payment.reversed', $reversal, ['payment_id' => $payment->getKey(), 'status' => 'confirmed'], ['reversal_id' => $reversal->getKey(), 'reason' => $reason]);

            return $reversal;
        }, attempts: 3);
    }

    public function outstanding(HrmPayrollItem $item): float
    {
        $paid = (float) $item->payments()->where('status', 'confirmed')->sum('amount');
        $reversed = (float) $item->payments()->where('status', 'reversed')->sum('amount');

        return round(max(0, (float) $item->net_salary - ($paid - $reversed)), 2);
    }

    private function confirmRecord(HrmPayrollPayment $payment, HrmPayrollItem $item, array $data): void
    {
        $reference = $data['provider_reference'] ?? $payment->provider_reference;
        if (blank($reference)) {
            throw ValidationException::withMessages(['provider_reference' => __('A payment confirmation reference is required.')]);
        }
        $paid = (float) $item->payments()->where('status', 'confirmed')->whereKeyNot($payment->getKey())->sum('amount');
        $reversed = (float) $item->payments()->where('status', 'reversed')->sum('amount');
        if ($paid - $reversed + (float) $payment->amount > (float) $item->net_salary) {
            throw ValidationException::withMessages(['amount' => __('Confirmed payments cannot exceed the approved net salary.')]);
        }
        $payment->forceFill(['status' => 'confirmed', 'provider_reference' => $reference, 'payment_date' => $data['payment_date'] ?? $payment->payment_date ?? today(),
            'confirmed_by' => auth()->id(), 'confirmed_at' => now(), 'notes' => $data['notes'] ?? $payment->notes])->save();
    }

    private function syncItemStatus(HrmPayrollItem $item): void
    {
        $confirmed = (float) $item->payments()->where('status', 'confirmed')->sum('amount');
        $reversed = (float) $item->payments()->where('status', 'reversed')->sum('amount');
        $netPaid = max(0, $confirmed - $reversed);
        $status = match (true) {
            $netPaid >= (float) $item->net_salary => 'paid',
            $netPaid > 0 => 'partially_paid',
            $item->payments()->where('status', 'on_hold')->exists() => 'on_hold',
            $item->payments()->where('status', 'pending')->exists(), $item->payments()->where('status', 'processing')->exists() => 'payment_pending',
            $item->payments()->where('status', 'failed')->exists() => 'payment_failed',
            $item->payments()->where('status', 'reversed')->exists() => 'reversed',
            $item->payments()->where('status', 'cancelled')->exists() => 'cancelled',
            default => 'not_yet_paid',
        };
        $item->forceFill(['payment_status' => $status])->save();
    }
}

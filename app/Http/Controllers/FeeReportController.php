<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeInvoice;
use App\Models\StudentFeePaymentAllocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;

class FeeReportController extends Controller
{
    private const REPORTS = [
        'daily_collection',
        'monthly_collection',
        'outstanding',
        'student_statement',
        'registration',
        'monthly_fee',
        'payment_method',
    ];

    private function authorizeReport(): void
    {
        abort_unless(
            auth()->user()?->can('ViewAny:FeePayment')
                || auth()->user()?->can('View:FeePayment'),
            403
        );
    }

    public function show(Request $request): View
    {
        $this->authorizeReport();

        $filters = $this->validateFilters($request);
        [$headers, $rows, $total] = $this->buildReport($filters);

        return view('admin.fee-reports.index', [
            'filters' => $filters,
            'headers' => $headers,
            'rows' => $rows,
            'total' => $total,
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'students' => Student::query()->orderBy('full_name')->get([
                'id', 'full_name', 'admission_number',
            ]),
            'reportTypes' => [
                'daily_collection' => 'Daily Collection',
                'monthly_collection' => 'Monthly Collection',
                'outstanding' => 'Outstanding Fees',
                'student_statement' => 'Student Fee Statement',
                'registration' => 'Registration Fee Report',
                'monthly_fee' => 'Monthly Fee Report',
                'payment_method' => 'Payment Method Report',
            ],
            'excelUrl' => route('admin.fee-reports.xlsx', $request->query()),
            'generatedAt' => now(),
        ]);
    }

    public function downloadXlsx(Request $request): BinaryFileResponse
    {
        $this->authorizeReport();

        $filters = $this->validateFilters($request);
        [$headers, $rows] = $this->buildReport($filters);

        $path = tempnam(sys_get_temp_dir(), 'fee-report-');

        if ($path === false) {
            throw new RuntimeException('Could not create Excel report.');
        }

        $writer = new Writer;
        $opened = false;
        $keepFile = false;

        try {
            $writer->openToFile($path);
            $opened = true;
            $writer->addRow(Row::fromValues($headers));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }

            $writer->close();
            $opened = false;

            $response = response()->download(
                $path,
                'fee-report-'.now()->format('Y-m-d-His').'.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )->deleteFileAfterSend(true);

            $keepFile = true;

            return $response;
        } finally {
            if ($opened) {
                $writer->close();
            }

            if (! $keepFile && is_file($path)) {
                unlink($path);
            }
        }
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'report' => ['nullable', Rule::in(self::REPORTS)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'payment_method' => [
                'nullable',
                Rule::in(['cash', 'bank_transfer', 'mobile_money', 'card_other']),
            ],
        ]) + ['report' => 'daily_collection'];
    }

    private function paymentQuery(array $filters): Builder
    {
        return FeePayment::query()
            ->with([
                'invoice.student',
                'invoice.grade',
                'invoice.academicYear',
                'allocations',
                'receiver',
                'generatedCredit',
            ])
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '>=', $date))
            ->when($filters['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '<=', $date))
            ->when($filters['payment_method'] ?? null, fn (Builder $q, $method) => $q->where('payment_method', $method))
            ->when($filters['academic_year_id'] ?? null, fn (Builder $q, $year) =>
                $q->whereHas('invoice', fn (Builder $invoice) => $invoice->where('academic_year_id', $year))
            )
            ->when($filters['student_id'] ?? null, fn (Builder $q, $student) =>
                $q->whereHas('invoice', fn (Builder $invoice) => $invoice->where('student_id', $student))
            )
            ->orderBy('paid_at')
            ->orderBy('id');
    }

    private function buildReport(array $filters): array
    {
        $type = $filters['report'];
        $payments = $this->paymentQuery($filters)->get();

        $money = fn ($value) => round((float) $value, 2);

        if ($type === 'outstanding') {
            $invoices = StudentFeeInvoice::query()
                ->with(['student', 'grade', 'academicYear', 'payments.allocations'])
                ->whereIn('status', ['unpaid', 'partial'])
                ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('billing_month', '>=', $date))
                ->when($filters['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('billing_month', '<=', $date))
                ->when($filters['academic_year_id'] ?? null, fn (Builder $q, $year) => $q->where('academic_year_id', $year))
                ->when($filters['student_id'] ?? null, fn (Builder $q, $student) => $q->where('student_id', $student))
                ->orderBy('billing_month')
                ->get();

            $rows = [];
            $total = 0;

            foreach ($invoices as $invoice) {
                $registrationPaid = $invoice->payments
                    ->flatMap->allocations
                    ->where('component', StudentFeePaymentAllocation::COMPONENT_REGISTRATION)
                    ->sum('amount');

                $monthlyPaid = $invoice->payments
                    ->flatMap->allocations
                    ->where('component', StudentFeePaymentAllocation::COMPONENT_MONTHLY)
                    ->sum('amount');

                $registrationDue = max(0, $money($invoice->registration_fee_amount) - $money($registrationPaid));
                $monthlyDue = max(0, $money($invoice->fee_amount) - $money($invoice->credit_applied) - $money($monthlyPaid));
                $balance = $registrationDue + $monthlyDue;

                if ($balance <= 0) {
                    continue;
                }

                $total += $balance;
                $rows[] = [
                    $invoice->student->admission_number,
                    $invoice->student->full_name,
                    $invoice->grade->name,
                    $invoice->academicYear->name,
                    $invoice->billing_month->format('Y-m'),
                    number_format($registrationDue, 2, '.', ''),
                    number_format($monthlyDue, 2, '.', ''),
                    number_format($balance, 2, '.', ''),
                ];
            }

            return [[
                'Admission No.',
                'Student',
                'Grade',
                'Academic Year',
                'Billing Month',
                'Registration Due',
                'Monthly Due',
                'Total Outstanding',
            ], $rows, $money($total)];
        }

        if ($type === 'student_statement') {
            $rows = [];
            $totalPaid = 0;

            foreach ($payments as $payment) {
                $totalPaid += $money($payment->amount);

                $registration = $payment->allocations
                    ->where('component', StudentFeePaymentAllocation::COMPONENT_REGISTRATION)->sum('amount');

                $monthly = $payment->allocations
                    ->where('component', StudentFeePaymentAllocation::COMPONENT_MONTHLY)->sum('amount');

                $rows[] = [
                    $payment->paid_at->format('Y-m-d H:i'),
                    $payment->receipt_number,
                    $payment->invoice->student->admission_number,
                    $payment->invoice->student->full_name,
                    $payment->invoice->billing_month->format('Y-m'),
                    number_format($payment->amount, 2, '.', ''),
                    number_format($registration, 2, '.', ''),
                    number_format($monthly, 2, '.', ''),
                    number_format($payment->generatedCredit?->amount ?? 0, 2, '.', ''),
                    str_replace('_', ' ', ucfirst($payment->payment_method)),
                    $payment->receiver?->name ?? '-',
                ];
            }

            return [[
                'Payment Date',
                'Receipt No.',
                'Admission No.',
                'Student',
                'Billing Month',
                'Amount Paid',
                'Registration',
                'Monthly',
                'Credit Generated',
                'Payment Method',
                'Received By',
            ], $rows, $money($totalPaid)];
        }

        if (in_array($type, ['registration', 'monthly_fee'], true)) {
            $component = $type === 'registration'
                ? StudentFeePaymentAllocation::COMPONENT_REGISTRATION
                : StudentFeePaymentAllocation::COMPONENT_MONTHLY;

            $rows = [];
            $total = 0;

            foreach ($payments as $payment) {
                $allocated = $money(
                    $payment->allocations
                        ->where('component', $component)
                        ->sum('amount')
                );

                if ($allocated <= 0) {
                    continue;
                }

                $total += $allocated;

                $rows[] = [
                    $payment->paid_at->format('Y-m-d'),
                    $payment->receipt_number,
                    $payment->invoice->student->admission_number,
                    $payment->invoice->student->full_name,
                    $payment->invoice->grade->name,
                    $payment->invoice->academicYear->name,
                    $payment->invoice->billing_month->format('Y-m'),
                    number_format($allocated, 2, '.', ''),
                    str_replace('_', ' ', ucfirst($payment->payment_method)),
                ];
            }

            return [[
                'Payment Date',
                'Receipt No.',
                'Admission No.',
                'Student',
                'Grade',
                'Academic Year',
                'Billing Month',
                'Amount Allocated',
                'Payment Method',
            ], $rows, $money($total)];
        }

        if ($type === 'payment_method') {
            $groups = $payments->groupBy('payment_method');
            $rows = [];
            $total = 0;

            foreach ($groups as $method => $items) {
                $amount = $money($items->sum('amount'));
                $total += $amount;
                $rows[] = [
                    str_replace('_', ' ', ucfirst($method)),
                    $items->count(),
                    number_format($amount, 2, '.', ''),
                ];
            }

            return [['Payment Method', 'Number of Payments', 'Total Collected'], $rows, $money($total)];
        }

        $grouped = $payments->groupBy(function ($payment) use ($type) {
            return $type === 'monthly_collection'
                ? $payment->paid_at->format('Y-m')
                : $payment->paid_at->format('Y-m-d');
        });

        $rows = [];
        $total = 0;

        foreach ($grouped as $period => $items) {
            $amount = $money($items->sum('amount'));
            $total += $amount;

            $rows[] = [
                $period,
                $items->count(),
                number_format($amount, 2, '.', ''),
            ];
        }

        return [[
            $type === 'monthly_collection' ? 'Month' : 'Date',
            'Number of Payments',
            'Total Collected',
        ], $rows, $money($total)];
    }
}

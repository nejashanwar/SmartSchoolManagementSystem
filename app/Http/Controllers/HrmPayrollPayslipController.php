<?php

namespace App\Http\Controllers;

use App\Models\HrmEmployee;
use App\Models\HrmPayrollItem;
use App\Services\HrmAuditService;
use App\Services\HrmPayrollPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class HrmPayrollPayslipController
{
    public function index(Request $request)
    {
        Gate::authorize('ViewOwnHrmPayslip');
        $employee = HrmEmployee::query()->where('user_id', $request->user()->getKey())->firstOrFail();
        $items = HrmPayrollItem::query()->with('run.period')->where('employee_id', $employee->getKey())->latest()->paginate(20);

        return view('hrm.payroll.my-payslips', compact('items'));
    }

    public function show(Request $request, HrmPayrollItem $item)
    {
        Gate::authorize('ViewOwnHrmPayslip');
        abort_unless((int) $item->employee?->user_id === (int) $request->user()->getKey(), 404);
        $item->load(['run.period', 'components', 'payments']);
        $paid = (float) $item->payments->where('status', 'confirmed')->sum('amount') - (float) $item->payments->where('status', 'reversed')->sum('amount');

        return view('hrm.payroll.payslip', ['item' => $item, 'paid' => max(0, $paid), 'outstanding' => app(HrmPayrollPaymentService::class)->outstanding($item)]);
    }

    public function download(Request $request, HrmPayrollItem $item)
    {
        Gate::authorize('DownloadOwnHrmPayslip');
        abort_unless((int) $item->employee?->user_id === (int) $request->user()->getKey(), 404);
        $item->load(['run.period', 'components', 'payments']);
        $paid = (float) $item->payments->where('status', 'confirmed')->sum('amount') - (float) $item->payments->where('status', 'reversed')->sum('amount');
        app(HrmAuditService::class)->record('payroll.payslip.downloaded', $item, [], ['employee_id' => $item->employee_id, 'payroll_run_id' => $item->payroll_run_id]);

        return response()->streamDownload(function () use ($item, $paid): void {
            echo view('hrm.payroll.payslip', ['item' => $item, 'paid' => max(0, $paid), 'outstanding' => app(HrmPayrollPaymentService::class)->outstanding($item)])->render();
        }, 'payslip-'.$item->employee_snapshot['employee_number'].'-'.$item->run->period->code.'.html', ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}

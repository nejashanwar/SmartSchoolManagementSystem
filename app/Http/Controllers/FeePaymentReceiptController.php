<?php

namespace App\Http\Controllers;

use App\Models\FeePayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeePaymentReceiptController extends Controller
{
    public function show(Request $request, FeePayment $feePayment): View
    {
        abort_unless(
            $request->user()?->can('View:FeePayment')
            || $request->user()?->can('ViewAny:FeePayment'),
            403
        );

        $payment = FeePayment::query()
            ->with([
                'invoice.student',
                'invoice.grade',
                'invoice.academicYear',
                'receiver',
                'allocations',
                'generatedCredit',
            ])
            ->findOrFail($feePayment->id);

        return view('admin.fee-payments.receipt', compact('payment'));
    }
}

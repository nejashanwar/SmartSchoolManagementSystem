<?php

namespace App\Http\Controllers;

use App\Models\FinanceReceipt;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceReceiptPrintController extends Controller
{
    public function show(Request $request, FinanceReceipt $financeReceipt): View
    {
        abort_unless(
            $request->user()?->can('ViewAny:FinanceManagement') ?? false,
            403,
        );

        $receipt = FinanceReceipt::query()
            ->with([
                'payment.cashAccount',
                'payment.allocations.invoice.student',
                'payment.allocations.invoice.items',
                'payment.journalEntry',
                'issuer',
            ])
            ->findOrFail($financeReceipt->id);

        abort_unless($receipt->payment !== null, 404);

        $school = SchoolSetting::query()->first();
        $schoolName = $school?->name ?? 'Madrasa Ifaa Islaamaa';
        $logoPath = public_path('images/logo.jpg');
        $hasLogo = file_exists($logoPath);

        return view('admin.finance-receipts.print', compact(
            'receipt',
            'school',
            'schoolName',
            'hasLogo',
        ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseOrderPrintController extends Controller
{
    public function show(Request $request, PurchaseOrder $purchaseOrder): View
    {
        abort_unless(
            $request->user()?->can('View:PurchaseOrder')
            || $request->user()?->can('ViewAny:PurchaseOrder'),
            403
        );

        $order = PurchaseOrder::query()
            ->with([
                'purchaseRequest',
                'supplier',
                'orderedBy',
                'items.purchaseRequestItem',
                'items.inventoryItem',
                'items.measurementUnit',
            ])
            ->findOrFail($purchaseOrder->id);

        $schoolName = SchoolSetting::query()->value('name')
            ?? 'Madrasa Ifaa Islaamaa';

        $logoPath = public_path('images/logo.jpg');
        $hasLogo = file_exists($logoPath);

        return view('admin.purchase-orders.print', compact(
            'order',
            'schoolName',
            'hasLogo',
        ));
    }
}

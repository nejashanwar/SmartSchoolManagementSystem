<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fee Receipt - {{ $payment->receipt_number }}</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 25px;
            background: #f1f5f9;
            color: #172033;
            font-family: Arial, sans-serif;
        }

        .actions {
            max-width: 800px;
            margin: 0 auto 15px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        button {
            border: 0;
            border-radius: 6px;
            padding: 11px 20px;
            cursor: pointer;
            color: white;
            background: #2563eb;
            font-weight: bold;
        }

        .print-button { background: #15803d; }

        .receipt {
            max-width: 800px;
            margin: auto;
            padding: 35px;
            background: white;
            border: 1px solid #e2e8f0;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #d97706;
            padding-bottom: 18px;
        }

        .logo {
            width: 85px;
            height: 85px;
            object-fit: contain;
            margin-bottom: 8px;
        }

        .school-name {
            font-size: 24px;
            font-weight: bold;
            margin: 5px 0;
        }

        .receipt-title {
            margin-top: 15px;
            font-size: 21px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .receipt-number {
            margin-top: 8px;
            color: #475569;
        }

        .section { margin-top: 25px; }

        .section h3 {
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 8px;
            font-size: 15px;
        }

        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 25px;
        }

        .item-label {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 4px;
        }

        .item-value {
            font-weight: bold;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        th, td {
            padding: 11px;
            border: 1px solid #cbd5e1;
            text-align: left;
            font-size: 13px;
        }

        th { background: #f8fafc; }

        .total {
            margin-top: 18px;
            padding: 16px;
            background: #fffbeb;
            border: 1px solid #fcd34d;
            display: flex;
            justify-content: space-between;
            font-size: 19px;
            font-weight: bold;
        }

        .footer {
            margin-top: 45px;
            display: flex;
            justify-content: space-between;
            gap: 25px;
        }

        .signature {
            width: 45%;
            border-top: 1px solid #64748b;
            padding-top: 8px;
            text-align: center;
            font-size: 12px;
        }

        .thank-you {
            text-align: center;
            margin-top: 35px;
            color: #475569;
            font-size: 13px;
        }

        @media print {
            @page { size: A4; margin: 12mm; }

            body { background: white; padding: 0; }
            .actions { display: none !important; }
            .receipt {
                border: 0;
                max-width: none;
                padding: 10px;
            }
        }

        @media (max-width: 600px) {
            body { padding: 10px; }
            .receipt { padding: 18px; }
            .details { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="actions">
    <button onclick="window.print()" class="print-button">Print Receipt</button>
    <button onclick="window.print()">Download PDF</button>
</div>

<div class="receipt">
    <div class="header">
        @if(file_exists(public_path('images/madrasa-ifaa-logo.png')))
            <img
                src="{{ asset('images/madrasa-ifaa-logo.png') }}"
                class="logo"
                alt="School Logo"
            >
        @endif

        <div class="school-name">Madrasaa Ifaa Islaamaa</div>
        <div>School Fee Management</div>
        <div class="receipt-title">PAYMENT RECEIPT</div>
        <div class="receipt-number">
            Receipt No: {{ $payment->receipt_number }}
        </div>
    </div>

    <div class="section">
        <h3>Student Information</h3>

        <div class="details">
            <div>
                <div class="item-label">Student Name</div>
                <div class="item-value">
                    {{ $payment->invoice->student->full_name }}
                </div>
            </div>

            <div>
                <div class="item-label">Admission Number</div>
                <div class="item-value">
                    {{ $payment->invoice->student->admission_number }}
                </div>
            </div>

            <div>
                <div class="item-label">Grade</div>
                <div class="item-value">
                    {{ $payment->invoice->grade->name ?? '—' }}
                </div>
            </div>

            <div>
                <div class="item-label">Academic Year</div>
                <div class="item-value">
                    {{ $payment->invoice->academicYear->name ?? '—' }}
                </div>
            </div>
        </div>
    </div>

    <div class="section">
        <h3>Payment Information</h3>

        <div class="details">
            <div>
                <div class="item-label">Payment Date</div>
                <div class="item-value">
                    {{ $payment->paid_at?->format('d M Y, h:i A') }}
                </div>
            </div>

            <div>
                <div class="item-label">Billing Month</div>
                <div class="item-value">
                    {{ $payment->invoice->billing_month?->format('F Y') }}
                </div>
            </div>

            <div>
                <div class="item-label">Payment Method</div>
                <div class="item-value">
                    {{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}
                </div>
            </div>

            <div>
                <div class="item-label">Transaction Reference</div>
                <div class="item-value">
                    {{ $payment->transaction_reference ?: '—' }}
                </div>
            </div>

            <div>
                <div class="item-label">Received By</div>
                <div class="item-value">
                    {{ $payment->receiver->name ?? 'System' }}
                </div>
            </div>

            <div>
                <div class="item-label">Invoice Status</div>
                <div class="item-value">
                    {{ ucfirst($payment->invoice->status) }}
                </div>
            </div>
        </div>
    </div>

    <div class="section">
        <h3>Payment Allocation</h3>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Amount (ETB)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payment->allocations as $allocation)
                    <tr>
                        <td>
                            {{ $allocation->component === 'registration'
                                ? 'Registration Fee'
                                : 'Monthly Fee' }}
                        </td>
                        <td>{{ number_format((float) $allocation->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td>Payment</td>
                        <td>{{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($payment->generatedCredit)
            <p>
                Student credit generated:
                <strong>
                    {{ number_format((float) $payment->generatedCredit->amount, 2) }} ETB
                </strong>
            </p>
        @endif

        <div class="total">
            <span>Total Paid</span>
            <span>{{ number_format((float) $payment->amount, 2) }} ETB</span>
        </div>
    </div>

    <div class="footer">
        <div class="signature">Cashier Signature</div>
        <div class="signature">School Stamp</div>
    </div>

    <div class="thank-you">
        Thank you for your payment. May Allah bless you.
    </div>
</div>

</body>
</html>

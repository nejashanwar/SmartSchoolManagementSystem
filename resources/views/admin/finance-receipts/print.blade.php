<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Finance Receipt - {{ $receipt->receipt_number }}</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 25px;
            background: #f1f5f9;
            color: #172033;
            font-family: Arial, Helvetica, sans-serif;
        }

        .actions {
            max-width: 850px;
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
            max-width: 850px;
            margin: auto;
            padding: 38px;
            background: white;
            border: 1px solid #e2e8f0;
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #b7791f;
            padding-bottom: 20px;
        }

        .logo {
            width: 82px;
            height: 82px;
            object-fit: contain;
            margin-bottom: 8px;
        }

        .school-name {
            font-size: 25px;
            font-weight: bold;
            margin: 5px 0;
        }

        .school-contact {
            color: #64748b;
            font-size: 12px;
            line-height: 1.7;
        }

        .receipt-title {
            margin-top: 18px;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .receipt-number {
            margin-top: 8px;
            color: #475569;
            font-size: 14px;
        }

        .section { margin-top: 27px; }

        .section h3 {
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 8px;
            margin-bottom: 15px;
            font-size: 15px;
            color: #1e293b;
        }

        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px 25px;
        }

        .item-label {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .item-value {
            font-weight: bold;
            font-size: 14px;
            overflow-wrap: anywhere;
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
            font-size: 12px;
        }

        th {
            background: #f8fafc;
            color: #334155;
        }

        .text-right { text-align: right; }

        .total {
            margin-top: 18px;
            padding: 17px;
            background: #fffbeb;
            border: 1px solid #fcd34d;
            display: flex;
            justify-content: space-between;
            gap: 15px;
            font-size: 19px;
            font-weight: bold;
        }

        .notes {
            margin-top: 12px;
            color: #475569;
            font-size: 12px;
            white-space: pre-wrap;
        }

        .footer {
            margin-top: 55px;
            display: flex;
            justify-content: space-between;
            gap: 35px;
        }

        .signature {
            width: 45%;
            border-top: 1px solid #64748b;
            padding-top: 9px;
            text-align: center;
            font-size: 12px;
        }

        .thank-you {
            text-align: center;
            margin-top: 35px;
            color: #475569;
            font-size: 12px;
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

            button { display: none !important; }
        }

        @media (max-width: 600px) {
            body { padding: 10px; }
            .receipt { padding: 18px; }
            .details { grid-template-columns: 1fr; }
            .total { font-size: 16px; }
        }
    </style>
</head>
<body>

<div class="actions">
    <button type="button" class="print-button" onclick="window.print()">
        Print Receipt
    </button>
    <button type="button" onclick="window.print()">
        Download PDF
    </button>
</div>

<div class="receipt">
    <header class="header">
        @if ($hasLogo)
            <img src="{{ asset('images/logo.jpg') }}" class="logo" alt="School Logo">
        @endif

        <div class="school-name">{{ $schoolName }}</div>

        <div class="school-contact">
            @if ($school?->address)
                <div>{{ $school->address }}</div>
            @endif
            @if ($school?->phone)
                <div>Phone: {{ $school->phone }}</div>
            @endif
            @if ($school?->contact_email)
                <div>Email: {{ $school->contact_email }}</div>
            @endif
        </div>

        <div class="receipt-title">FINANCE PAYMENT RECEIPT</div>
        <div class="receipt-number">
            Receipt No: <strong>{{ $receipt->receipt_number }}</strong>
        </div>
    </header>

    <section class="section">
        <h3>Receipt Information</h3>
        <div class="details">
            <div>
                <div class="item-label">Receipt Date</div>
                <div class="item-value">
                    {{ $receipt->receipt_date?->format('d M Y') ?? '—' }}
                </div>
            </div>
            <div>
                <div class="item-label">Received From</div>
                <div class="item-value">{{ $receipt->received_from ?? '—' }}</div>
            </div>
            <div>
                <div class="item-label">Receipt Issued By</div>
                <div class="item-value">{{ $receipt->issuer?->name ?? '—' }}</div>
            </div>
            <div>
                <div class="item-label">Payment Number</div>
                <div class="item-value">{{ $receipt->payment->payment_number }}</div>
            </div>
        </div>
    </section>

    <section class="section">
        <h3>Payment Details</h3>
        <div class="details">
            <div>
                <div class="item-label">Payment Date</div>
                <div class="item-value">
                    {{ $receipt->payment->payment_date?->format('d M Y') ?? '—' }}
                </div>
            </div>
            <div>
                <div class="item-label">Payment Method</div>
                <div class="item-value">
                    {{ ucfirst(str_replace('_', ' ', $receipt->payment->payment_method ?? '—')) }}
                </div>
            </div>
            <div>
                <div class="item-label">Cash / Bank Account</div>
                <div class="item-value">
                    {{ $receipt->payment->cashAccount?->account_name
                        ?? $receipt->payment->cashAccount?->name
                        ?? '—' }}
                </div>
            </div>
            <div>
                <div class="item-label">Reference Number</div>
                <div class="item-value">{{ $receipt->payment->reference_number ?? '—' }}</div>
            </div>
            <div>
                <div class="item-label">Payment Status</div>
                <div class="item-value">
                    {{ ucfirst(str_replace('_', ' ', $receipt->payment->status)) }}
                </div>
            </div>
            <div>
                <div class="item-label">Journal Entry</div>
                <div class="item-value">
                    {{ $receipt->payment->journalEntry?->entry_number ?? '—' }}
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <h3>Invoice Allocations</h3>

        <table>
            <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th>Customer / Student</th>
                    <th>Invoice Date</th>
                    <th class="text-right">Allocated Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($receipt->payment->allocations as $allocation)
                    <tr>
                        <td>{{ $allocation->invoice?->invoice_number ?? 'Invoice unavailable' }}</td>
                        <td>
                            {{ $allocation->invoice?->customer_name
                                ?? $allocation->invoice?->student?->full_name
                                ?? '—' }}
                        </td>
                        <td>
                            {{ $allocation->invoice?->invoice_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="text-right">
                            {{ number_format((float) $allocation->amount, 2) }} ETB
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;">No invoice allocations found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="total">
            <span>Total Amount Received</span>
            <span>{{ number_format((float) $receipt->payment->amount, 2) }} ETB</span>
        </div>

        @if ($receipt->notes)
            <div class="notes"><strong>Receipt Notes:</strong> {{ $receipt->notes }}</div>
        @endif

        @if ($receipt->payment->notes)
            <div class="notes"><strong>Payment Notes:</strong> {{ $receipt->payment->notes }}</div>
        @endif
    </section>

    <div class="footer">
        <div class="signature">Received By</div>
        <div class="signature">Authorized Signature</div>
    </div>

    <div class="thank-you">
        Thank you. This receipt confirms the payment recorded by {{ $schoolName }}.
    </div>
</div>

</body>
</html>

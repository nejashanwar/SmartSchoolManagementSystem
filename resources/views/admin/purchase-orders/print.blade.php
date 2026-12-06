<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order {{ $order->po_number }}</title>

    <style>
        :root {
            --navy: #172b4d;
            --navy-dark: #10213b;
            --gold: #c6a04a;
            --gold-light: #ead9a8;
            --ink: #263445;
            --muted: #64748b;
            --line: #d9e0e8;
            --paper: #ffffff;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 28px;
            background: #eef1f5;
            color: var(--ink);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
        }

        .toolbar {
            max-width: 900px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .toolbar button {
            border: 0;
            border-radius: 6px;
            padding: 10px 18px;
            background: var(--navy);
            color: white;
            cursor: pointer;
            font-weight: 700;
        }

        .toolbar .back {
            background: #64748b;
        }

        .sheet {
            position: relative;
            max-width: 900px;
            min-height: 1050px;
            margin: auto;
            padding: 38px 42px;
            background: var(--paper);
            border: 5px double var(--gold);
            outline: 2px solid var(--navy);
            outline-offset: -11px;
            box-shadow: 0 8px 30px rgba(15, 23, 42, .12);
        }

        .top-line {
            height: 7px;
            margin: -12px -14px 25px;
            background: linear-gradient(90deg, var(--navy), var(--gold), var(--navy));
        }

        .school-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 18px;
            padding-bottom: 18px;
            border-bottom: 2px solid var(--gold);
            text-align: center;
        }

        .school-logo {
            width: 76px;
            height: 76px;
            object-fit: contain;
        }

        .school-name {
            margin: 0;
            color: var(--navy);
            font-size: 25px;
            font-weight: 800;
            letter-spacing: .5px;
        }

        .school-subtitle {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .document-title {
            margin: 25px 0 20px;
            text-align: center;
        }

        .document-title h2 {
            margin: 0;
            color: var(--navy);
            font-size: 25px;
            letter-spacing: 3px;
        }

        .document-title span {
            display: inline-block;
            margin-top: 8px;
            padding: 5px 15px;
            border: 1px solid var(--gold);
            border-radius: 20px;
            color: var(--navy);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px 25px;
            margin-bottom: 22px;
        }

        .panel {
            padding: 14px 16px;
            border: 1px solid var(--line);
            border-top: 3px solid var(--gold);
            border-radius: 4px;
        }

        .panel h3 {
            margin: 0 0 12px;
            color: var(--navy);
            font-size: 12px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .field {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 7px 0;
        }

        .field .label { color: var(--muted); }
        .field .value { text-align: right; font-weight: 700; }

        .supplier-panel { min-height: 130px; }
        .supplier-name { color: var(--navy); font-size: 16px; font-weight: 800; }

        .items-title {
            margin: 25px 0 10px;
            color: var(--navy);
            font-size: 13px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead { display: table-header-group; }

        th {
            padding: 11px 8px;
            background: var(--navy);
            color: white;
            border: 1px solid var(--navy);
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }

        td {
            padding: 10px 8px;
            border: 1px solid var(--line);
            vertical-align: top;
        }

        tbody tr:nth-child(even) { background: #f7f8fa; }

        .number { text-align: right; white-space: nowrap; }
        .center { text-align: center; }

        .totals-wrap {
            display: flex;
            justify-content: flex-end;
            margin-top: 16px;
        }

        .totals {
            width: 310px;
        }

        .totals .field {
            padding: 6px 0;
            margin: 0;
            border-bottom: 1px solid var(--line);
        }

        .totals .grand-total {
            margin-top: 5px;
            padding: 12px;
            background: var(--navy);
            color: white;
            font-size: 16px;
            font-weight: 800;
        }

        .notes-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 28px;
        }

        .notes-box {
            min-height: 80px;
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 4px;
        }

        .notes-box h4 {
            margin: 0 0 8px;
            color: var(--navy);
            font-size: 11px;
            text-transform: uppercase;
        }

        .notes-box p {
            margin: 0;
            line-height: 1.6;
            white-space: pre-line;
        }

        .signature-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-top: 55px;
            text-align: center;
        }

        .signature {
            padding-top: 9px;
            border-top: 1px solid var(--navy);
            color: var(--muted);
            font-size: 11px;
        }

        .footer {
            margin-top: 45px;
            padding-top: 12px;
            border-top: 2px solid var(--gold);
            color: var(--muted);
            text-align: center;
            font-size: 10px;
            line-height: 1.6;
        }

        .footer strong { color: var(--navy); }

        @media print {
            @page { size: A4; margin: 10mm; }

            body {
                padding: 0;
                background: white;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .toolbar { display: none !important; }

            .sheet {
                width: 100%;
                max-width: none;
                min-height: auto;
                margin: 0;
                padding: 25px 30px;
                border: 5px double var(--gold);
                outline: 2px solid var(--navy);
                outline-offset: -11px;
                box-shadow: none;
            }

            .panel, .notes-box, tr {
                break-inside: avoid;
            }
        }

        @media screen and (max-width: 650px) {
            body { padding: 10px; }
            .sheet { padding: 28px 20px; }
            .meta-grid, .notes-grid, .signature-row {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .school-name { font-size: 19px; }
            .school-logo { width: 58px; height: 58px; }
            .table-wrap { overflow-x: auto; }
            table { min-width: 650px; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <button class="back" onclick="history.back()">Back</button>
    <button onclick="window.print()">Print Purchase Order</button>
</div>

<main class="sheet">
    <div class="top-line"></div>

    <header class="school-header">
        @if($hasLogo)
            <img
                class="school-logo"
                src="{{ asset('images/logo.jpg') }}"
                alt="School Logo"
            >
        @endif

        <div>
            <h1 class="school-name">{{ $schoolName }}</h1>
            <p class="school-subtitle">Official School Procurement Document</p>
        </div>
    </header>

    <div class="document-title">
        <h2>PURCHASE ORDER</h2>
        <span>{{ strtoupper(str_replace('_', ' ', $order->status)) }}</span>
    </div>

    <section class="meta-grid">
        <div class="panel">
            <h3>Order Information</h3>

            <div class="field">
                <span class="label">PO Number</span>
                <span class="value">{{ $order->po_number }}</span>
            </div>

            <div class="field">
                <span class="label">Request Number</span>
                <span class="value">{{ $order->purchaseRequest?->request_number ?? '—' }}</span>
            </div>

            <div class="field">
                <span class="label">Order Date</span>
                <span class="value">{{ $order->order_date?->format('d M Y') ?? '—' }}</span>
            </div>

            <div class="field">
                <span class="label">Expected Delivery</span>
                <span class="value">{{ $order->expected_delivery_date?->format('d M Y') ?? 'Not specified' }}</span>
            </div>

            <div class="field">
                <span class="label">Prepared By</span>
                <span class="value">{{ $order->orderedBy?->name ?? '—' }}</span>
            </div>
        </div>

        <div class="panel supplier-panel">
            <h3>Supplier Information</h3>

            <div class="supplier-name">
                {{ $order->supplier?->name ?? '—' }}
            </div>

            <p>{{ $order->supplier?->contact_person ?? '' }}</p>
            <p>{{ $order->supplier?->address ?? '' }}</p>

            <div class="field">
                <span class="label">Phone</span>
                <span class="value">{{ $order->supplier?->phone ?? '—' }}</span>
            </div>

            <div class="field">
                <span class="label">Email</span>
                <span class="value">{{ $order->supplier?->email ?? '—' }}</span>
            </div>
        </div>
    </section>

    <h3 class="items-title">Ordered Items & Description</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th class="center">No.</th>
                    <th>Item / Description</th>
                    <th>Unit</th>
                    <th class="number">Quantity</th>
                    <th class="number">Unit Price</th>
                    <th class="number">Tax</th>
                    <th class="number">Line Total</th>
                </tr>
            </thead>

            <tbody>
                @forelse($order->items as $index => $item)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $item->item_name }}</strong>
                            @if($item->notes)
                                <br><small>{{ $item->notes }}</small>
                            @endif
                        </td>
                        <td>{{ $item->unit_name }}</td>
                        <td class="number">{{ number_format((float) $item->quantity, 3) }}</td>
                        <td class="number">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="number">{{ number_format((float) $item->tax_rate, 3) }}%</td>
                        <td class="number">{{ number_format((float) $item->line_total, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="center">No items found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="totals-wrap">
        <div class="totals">
            <div class="field">
                <span class="label">Subtotal</span>
                <strong>{{ number_format((float) $order->subtotal, 2) }} ETB</strong>
            </div>

            <div class="field">
                <span class="label">Discount</span>
                <strong>{{ number_format((float) $order->discount_amount, 2) }} ETB</strong>
            </div>

            <div class="field">
                <span class="label">Tax</span>
                <strong>{{ number_format((float) $order->tax_amount, 2) }} ETB</strong>
            </div>

            <div class="grand-total">
                <div class="field">
                    <span>GRAND TOTAL</span>
                    <span>{{ number_format((float) $order->grand_total, 2) }} ETB</span>
                </div>
            </div>
        </div>
    </div>

    <section class="notes-grid">
        <div class="notes-box">
            <h4>Delivery Information</h4>
            <p>{{ $order->delivery_address ?: 'No delivery address specified.' }}

{{ $order->delivery_instructions ?: '' }}</p>
        </div>

        <div class="notes-box">
            <h4>Payment Terms</h4>
            <p>{{ $order->payment_terms ?: 'No payment terms specified.' }}</p>
        </div>

        @if($order->notes)
            <div class="notes-box" style="grid-column: 1 / -1;">
                <h4>Additional Notes</h4>
                <p>{{ $order->notes }}</p>
            </div>
        @endif
    </section>

    @if($order->cancellation_reason)
        <div class="notes-box" style="margin-top: 14px;">
            <h4>Cancellation Reason</h4>
            <p>{{ $order->cancellation_reason }}</p>
        </div>
    @endif

    <section class="signature-row">
        <div class="signature">
            Prepared By — {{ $order->orderedBy?->name ?? 'Authorized Staff' }}
        </div>
        <div class="signature">
            Authorized Signature / Stamp
        </div>
    </section>

    <footer class="footer">
        <strong>{{ $schoolName }}</strong><br>
        This is an official procurement document generated by the School Management System.
    </footer>
</main>

</body>
</html>

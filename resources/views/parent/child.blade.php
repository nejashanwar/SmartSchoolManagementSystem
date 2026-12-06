<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $student->full_name }} · Parent Portal</title>
    <style>
        :root{--navy:#10243a;--gold:#c99a35;--gold-soft:#fbf5e8;--ink:#1d2938;--muted:#718096;--line:#e5eaf0;--bg:#f3f6fa;--white:#fff;--green:#16794a;--red:#b42318;--blue:#245b91}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .topbar{background:var(--navy);color:white;border-bottom:4px solid var(--gold)}.top-inner{max-width:1180px;margin:auto;padding:17px 23px;display:flex;align-items:center;justify-content:space-between;gap:16px}
        .brand{display:flex;align-items:center;gap:12px}.brand img{width:50px;height:50px;object-fit:contain;background:white;border-radius:11px;padding:4px}.brand-name{font-weight:850;font-size:14px}.brand-sub{font-size:11px;color:#c9d5e2;margin-top:3px}
        main{max-width:1180px;margin:26px auto;padding:0 22px 45px}.back{color:#f1d28e;text-decoration:none;font-weight:700;font-size:13px}.top-actions{display:flex;align-items:center;gap:14px}
        .btn{border:0;border-radius:9px;padding:10px 15px;font-weight:750;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.btn-gold{background:var(--gold);color:#172638}.btn-outline{border:1px solid #718096;color:white;background:transparent}
        .intro{margin:24px 0 18px}.eyebrow{color:#9a711d;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.12em}h1{font-size:clamp(25px,4vw,34px);margin:5px 0;color:var(--navy)}h2{font-size:19px;color:var(--navy);margin:0 0 15px}.muted{color:var(--muted);font-size:13px}
        .card{background:white;border:1px solid var(--line);border-radius:15px;padding:20px;margin-top:17px;box-shadow:0 5px 18px #142b4408}
        .profile-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.profile-item{padding:13px;background:#f7f9fc;border:1px solid #edf1f5;border-radius:10px}.profile-item span{display:block;font-size:11px;color:var(--muted);font-weight:750}.profile-item strong{display:block;margin-top:5px;color:var(--navy);font-size:14px}
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.stat{background:#f7f9fc;border:1px solid #edf1f5;border-radius:11px;padding:15px}.stat span{display:block;color:var(--muted);font-size:11px;font-weight:750}.stat strong{display:block;color:var(--navy);font-size:21px;margin-top:6px}
        .table-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:10px}table{width:100%;border-collapse:collapse;min-width:650px}th,td{text-align:left;padding:11px 13px;border-bottom:1px solid var(--line);font-size:13px}th{background:#f7f9fc;color:#536477;font-size:11px;text-transform:uppercase;letter-spacing:.04em}tr:last-child td{border-bottom:0}
        .status{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:800;text-transform:capitalize}.paid{background:#e8f6ee;color:var(--green)}.partial{background:#fff4df;color:#98620a}.unpaid{background:#feeeec;color:var(--red)}.other{background:#edf3fa;color:var(--blue)}
        form.filters{display:flex;gap:9px;align-items:center;flex-wrap:wrap;margin:0 0 15px}input{padding:9px 11px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}.btn-filter{background:var(--navy);color:white}.btn-print{background:var(--gold);color:#172638}
        .notice{padding:13px 15px;background:var(--gold-soft);border:1px solid #f0dfb8;border-radius:10px;color:#725516;font-size:13px}.empty{padding:20px;text-align:center;color:var(--muted);background:#f8fafc;border-radius:10px}
        .invoice-block{padding:15px 0;border-bottom:1px solid var(--line)}.invoice-block:last-child{border-bottom:0;padding-bottom:0}.invoice-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px}.invoice-head strong{color:var(--navy)}
        .invoice-totals{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin:10px 0}.invoice-total{background:#f7f9fc;border-radius:8px;padding:10px}.invoice-total span{display:block;color:var(--muted);font-size:10px;font-weight:750}.invoice-total strong{display:block;margin-top:4px;font-size:14px;color:var(--navy)}
        footer{text-align:center;color:var(--muted);font-size:12px;padding:20px}
        @media(max-width:760px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.profile-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.invoice-totals{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:520px){main{padding:0 13px 30px;margin:18px auto}.top-inner{padding:13px 14px}.brand img{width:43px;height:43px}.brand-name{font-size:12px}.brand-sub{font-size:10px}.top-actions{gap:6px}.btn{padding:9px 10px;font-size:12px}.card{padding:14px}.profile-grid{grid-template-columns:1fr 1fr}.stats{gap:8px}.stat{padding:12px}.stat strong{font-size:18px}.invoice-head{align-items:flex-start;flex-direction:column}}
        @media print{body{background:white}.topbar,.print-hide,footer{display:none!important}main{max-width:none;margin:0;padding:0}.card{box-shadow:none;break-inside:avoid;border:1px solid #ddd}.table-wrap{overflow:visible}table{min-width:0}th,td{font-size:10px;padding:6px}.invoice-block{break-inside:avoid}}
    </style>
</head>
<body>
<header class="topbar">
    <div class="top-inner">
        <div class="brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="Madrasaa Ifaa Islaamaa logo">
            <div><div class="brand-name">MADRASAA IFAA ISLAAMAA</div><div class="brand-sub">Parent Portal · Student details</div></div>
        </div>
        <div class="top-actions">
            <a class="back" href="{{ route('parent.dashboard') }}">← Dashboard</a>
            <form method="post" action="{{ route('parent.logout') }}" class="print-hide">@csrf<button class="btn btn-outline" type="submit">Sign out</button></form>
        </div>
    </div>
</header>

<main>
    @php
        $invoices = $student->feeInvoices->sortByDesc('billing_month');
        $allAllocations = $invoices->flatMap(fn ($invoice) => $invoice->payments->flatMap(fn ($payment) => $payment->allocations));
        $totalPaid = (float) $allAllocations->sum('amount');
        $registrationPaid = (float) $allAllocations->where('component', 'registration')->sum('amount');
        $monthlyPaid = (float) $allAllocations->where('component', 'monthly')->sum('amount');
        $registrationDue = 0;
        $monthlyDue = 0;
        foreach ($invoices as $invoice) {
            $allocations = $invoice->payments->flatMap(fn ($payment) => $payment->allocations);
            $registrationDue += max(0, (float) $invoice->registration_fee_amount - (float) $allocations->where('component', 'registration')->sum('amount'));
            $monthlyDue += max(0, (float) $invoice->fee_amount - (float) $invoice->credit_applied - (float) $allocations->where('component', 'monthly')->sum('amount'));
        }
        $totalCredit = (float) $student->feeCredits->sum('remaining_amount');
        $enrollment = $currentEnrollment;
    @endphp

    <div class="intro">
        <div class="eyebrow">Student profile</div>
        <h1>{{ $student->full_name }}</h1>
        <div class="muted">Admission No: {{ $student->admission_number }}</div>
    </div>

    <section class="card">
        <h2>Academic information</h2>
        @if($enrollment)
            <div class="profile-grid">
                <div class="profile-item"><span>GRADE</span><strong>{{ $enrollment->grade?->name ?? 'Not assigned' }}</strong></div>
                <div class="profile-item"><span>SECTION</span><strong>{{ $enrollment->section?->name ?? 'Not assigned' }}</strong></div>
                <div class="profile-item"><span>ACADEMIC YEAR</span><strong>{{ $enrollment->academicYear?->name ?? 'Not assigned' }}</strong></div>
            </div>
        @else
            <div class="notice">No completed academic enrollment is available yet.</div>
        @endif
    </section>

    <section class="card">
        <h2>Fee account summary</h2>
        <div class="stats">
            <div class="stat"><span>TOTAL PAID · ETB</span><strong>{{ number_format($totalPaid, 2) }}</strong></div>
            <div class="stat"><span>REGISTRATION PAID · ETB</span><strong>{{ number_format($registrationPaid, 2) }}</strong></div>
            <div class="stat"><span>MONTHLY PAID · ETB</span><strong>{{ number_format($monthlyPaid, 2) }}</strong></div>
            <div class="stat"><span>TOTAL OUTSTANDING · ETB</span><strong>{{ number_format($registrationDue + $monthlyDue, 2) }}</strong></div>
        </div>
        <div class="stats" style="margin-top:12px">
            <div class="stat"><span>REGISTRATION DUE · ETB</span><strong>{{ number_format($registrationDue, 2) }}</strong></div>
            <div class="stat"><span>MONTHLY DUE · ETB</span><strong>{{ number_format($monthlyDue, 2) }}</strong></div>
            <div class="stat"><span>AVAILABLE CREDIT · ETB</span><strong>{{ number_format($totalCredit, 2) }}</strong></div>
            <div class="stat"><span>INVOICE COUNT</span><strong>{{ $invoices->count() }}</strong></div>
        </div>
        <p class="muted">Payments are shown from recorded registration and monthly allocations. Unused credit is displayed separately and is not counted as cash received.</p>
    </section>

    <section class="card">
        <h2>Monthly fee invoices</h2>
        @forelse($invoices as $invoice)
            @php
                $invoiceAllocations = $invoice->payments->flatMap(fn ($payment) => $payment->allocations);
                $invoiceRegistrationPaid = (float) $invoiceAllocations->where('component', 'registration')->sum('amount');
                $invoiceMonthlyPaid = (float) $invoiceAllocations->where('component', 'monthly')->sum('amount');
                $invoiceRegistrationDue = max(0, (float) $invoice->registration_fee_amount - $invoiceRegistrationPaid);
                $invoiceMonthlyDue = max(0, (float) $invoice->fee_amount - (float) $invoice->credit_applied - $invoiceMonthlyPaid);
            @endphp
            <div class="invoice-block">
                <div class="invoice-head">
                    <strong>{{ $invoice->billing_month?->format('F Y') ?? 'Invoice' }}</strong>
                    <span class="status {{ in_array($invoice->status, ['paid','partial','unpaid'], true) ? $invoice->status : 'other' }}">{{ ucfirst($invoice->status) }}</span>
                </div>
                <div class="invoice-totals">
                    <div class="invoice-total"><span>REGISTRATION FEE</span><strong>{{ number_format((float) $invoice->registration_fee_amount, 2) }}</strong></div>
                    <div class="invoice-total"><span>REGISTRATION PAID</span><strong>{{ number_format($invoiceRegistrationPaid, 2) }}</strong></div>
                    <div class="invoice-total"><span>MONTHLY FEE</span><strong>{{ number_format((float) $invoice->fee_amount, 2) }}</strong></div>
                    <div class="invoice-total"><span>MONTHLY PAID</span><strong>{{ number_format($invoiceMonthlyPaid, 2) }}</strong></div>
                    <div class="invoice-total"><span>CREDIT APPLIED</span><strong>{{ number_format((float) $invoice->credit_applied, 2) }}</strong></div>
                    <div class="invoice-total"><span>REGISTRATION DUE</span><strong>{{ number_format($invoiceRegistrationDue, 2) }}</strong></div>
                    <div class="invoice-total"><span>MONTHLY DUE</span><strong>{{ number_format($invoiceMonthlyDue, 2) }}</strong></div>
                    <div class="invoice-total"><span>TOTAL DUE</span><strong>{{ number_format($invoiceRegistrationDue + $invoiceMonthlyDue, 2) }}</strong></div>
                </div>
                @if($invoice->payments->isNotEmpty())
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Receipt</th><th>Date</th><th>Amount · ETB</th><th>Method</th></tr></thead>
                            <tbody>
                            @foreach($invoice->payments->sortByDesc('paid_at') as $payment)
                                <tr>
                                    <td>{{ $payment->receipt_number }}</td>
                                    <td>{{ $payment->paid_at?->format('d M Y') ?? '—' }}</td>
                                    <td>{{ number_format((float) $payment->amount, 2) }}</td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="muted">No payment has been recorded for this invoice.</div>
                @endif
            </div>
        @empty
            <div class="empty">No fee invoices have been generated for this student yet.</div>
        @endforelse
    </section>

    <section class="card">
        <h2>Monthly attendance</h2>
        <form class="filters print-hide" method="get">
            <label for="month" class="muted">Select month</label>
            <input id="month" type="month" name="month" value="{{ $report['month'] }}">
            <button class="btn btn-filter" type="submit">View</button>
            <button class="btn btn-print" type="button" onclick="window.print()">Print this page</button>
        </form>
        <div class="notice" style="margin-bottom:14px">
            Attendance: <strong>{{ $report['attendance_percentage'] === null ? '—' : $report['attendance_percentage'].'%' }}</strong>
            · Present or late out of {{ $report['session_count'] }} completed sessions
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Teacher</th><th>Session</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($report['sessions'] as $session)
                    <tr>
                        <td>{{ $session->session_date->format('M j, Y') }}</td>
                        <td>{{ $session->teacherProfile?->user?->name ?? 'Unassigned' }}</td>
                        <td>{{ $session->name }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $session->records->first()?->status ?? 'not recorded')) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No completed sessions for this month.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>Published examination results</h2>
        @if($results->isEmpty())
            <div class="empty">No examination results have been published yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Examination</th><th>Term</th><th>Average</th><th>Section rank</th><th>Grade</th><th class="print-hide">Report card</th></tr></thead>
                    <tbody>
                    @foreach($results as $result)
                        <tr>
                            <td>{{ $result->exam->name }}</td>
                            <td>{{ $result->exam->term?->name ?? '—' }}</td>
                            <td>{{ $result->average_percentage }}%</td>
                            <td>{{ $result->section_rank ?? '—' }}</td>
                            <td>{{ $result->grade_label }}</td>
                            <td class="print-hide"><a href="{{ route('parent.results.show', [$student, $result]) }}">View report card</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>
<footer>Madrasaa Ifaa Islaamaa · Parent Portal</footer>
</body>
</html>

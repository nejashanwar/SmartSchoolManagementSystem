<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Parent Dashboard · Madrasaa Ifaa Islaamaa</title>
    <style>
        :root{--navy:#10243a;--gold:#c99a35;--gold-soft:#fbf5e8;--ink:#1d2938;--muted:#718096;--line:#e5eaf0;--bg:#f3f6fa;--white:#fff;--green:#16794a;--red:#b42318;--blue:#245b91}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .topbar{background:var(--navy);color:white;border-bottom:4px solid var(--gold)}.top-inner{max-width:1180px;margin:auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:18px}
        .brand{display:flex;align-items:center;gap:13px;min-width:0}.brand img{width:54px;height:54px;object-fit:contain;background:white;border-radius:12px;padding:4px}.brand-name{font-weight:800;letter-spacing:.02em}.brand-sub{font-size:12px;color:#c9d5e2;margin-top:3px}
        .top-actions{display:flex;align-items:center;gap:14px}.welcome{font-size:14px;color:#e5edf5}.welcome strong{color:white}.btn{border:0;border-radius:9px;padding:10px 15px;font-weight:750;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
        .btn-gold{background:var(--gold);color:#172638}.btn-outline{border:1px solid #718096;color:white;background:transparent}
        main{max-width:1180px;margin:30px auto;padding:0 22px 50px}.intro{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:22px}.eyebrow{color:#9a711d;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.12em}h1{font-size:clamp(25px,4vw,34px);margin:5px 0 4px;color:var(--navy)}.muted{color:var(--muted);font-size:14px}
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:20px 0}.stat,.student-card{background:var(--white);border:1px solid var(--line);border-radius:15px;box-shadow:0 5px 18px #142b4408}.stat{padding:18px}.stat-label{font-size:12px;color:var(--muted);font-weight:700}.stat-value{font-size:25px;font-weight:850;color:var(--navy);margin-top:7px}.stat-note{font-size:12px;color:var(--muted);margin-top:3px}
        .section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:28px 0 13px}.section-heading h2{font-size:20px;color:var(--navy);margin:0}.count{background:var(--gold-soft);color:#805d14;border-radius:30px;padding:5px 10px;font-size:12px;font-weight:800}
        .student-list{display:grid;gap:16px}.student-card{padding:20px;margin-bottom:16px}.student-head{display:flex;justify-content:space-between;align-items:flex-start;gap:15px}.student-name{font-size:19px;font-weight:850;color:var(--navy);text-decoration:none}.student-name:hover{color:#9a711d}.student-meta{font-size:13px;color:var(--muted);margin-top:7px}.student-link{white-space:nowrap}
        .student-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:17px 0}.mini{background:#f7f9fc;border:1px solid #edf1f5;border-radius:10px;padding:12px}.mini span{display:block;color:var(--muted);font-size:11px;font-weight:700}.mini strong{display:block;margin-top:5px;color:var(--navy);font-size:17px}
        .fee-title{font-size:14px;font-weight:850;color:var(--navy);margin:18px 0 8px}.table-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:10px}table{width:100%;border-collapse:collapse;min-width:620px}th,td{text-align:left;padding:11px 13px;border-bottom:1px solid var(--line);font-size:13px}th{background:#f7f9fc;color:#536477;font-size:11px;text-transform:uppercase;letter-spacing:.05em}tr:last-child td{border-bottom:0}.status{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:800;text-transform:capitalize}.status-paid{background:#e8f6ee;color:var(--green)}.status-partial{background:#fff4df;color:#98620a}.status-unpaid{background:#feeeec;color:var(--red)}.status-other{background:#edf3fa;color:var(--blue)}
        .empty{padding:26px;text-align:center;background:white;border:1px dashed #cbd5e1;border-radius:14px;color:var(--muted)}.notice{padding:13px 15px;background:var(--gold-soft);border:1px solid #f0dfb8;border-radius:10px;color:#725516;font-size:13px}
        footer{text-align:center;color:var(--muted);font-size:12px;padding:22px}

        .portal-topbar{background:var(--navy);color:#fff;border-bottom:4px solid var(--gold)}
        .top-inner{max-width:none;padding:13px 25px}
        .brand img{width:48px;height:48px}
        .portal-layout{display:grid;grid-template-columns:255px minmax(0,1fr);min-height:calc(100vh - 82px)}
        .sidebar{background:#fff;border-right:1px solid var(--line);padding:24px 15px;position:sticky;top:0;height:calc(100vh - 82px);overflow-y:auto}
        .sidebar-label{font-size:10px;font-weight:850;letter-spacing:.13em;text-transform:uppercase;color:#8794a4;padding:7px 12px 12px}
        .nav-link{display:flex;align-items:center;gap:12px;padding:12px 13px;margin:4px 0;border-radius:9px;text-decoration:none;color:#526174;font-size:13px;font-weight:700;transition:.18s}
        .nav-link:hover{background:#f3f6fa;color:var(--navy)}
        .nav-link.is-active{background:var(--gold-soft);color:#805d14;border-left:3px solid var(--gold)}
        .nav-icon{width:22px;text-align:center;font-size:17px}
        .portal-content{min-width:0;padding:28px clamp(15px,3vw,38px) 50px}
        /* Keep the parent portal sidebar and content side by side on desktop. */
        .portal-layout{display:grid!important;grid-template-columns:255px minmax(0,1fr)!important;align-items:start;width:100%}
        .sidebar{width:255px;min-width:255px}
        main.portal-content{display:block;width:100%;max-width:none!important;min-width:0;margin:0!important;padding:28px clamp(15px,3vw,38px) 50px!important}
        @media(min-width:801px){
            .portal-layout{grid-template-columns:255px minmax(0,1fr)!important}
            .sidebar{position:sticky;top:0;height:calc(100vh - 82px)}
        }
        .portal-page{display:none}
        .portal-page.is-active{display:block}
        .welcome-panel{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:22px}
        .welcome-panel h1{margin:5px 0 4px}
        .sidebar-footer{margin-top:25px;padding:14px 12px;border-top:1px solid var(--line);font-size:11px;color:var(--muted);line-height:1.6}
        @media(max-width:800px){
            .portal-layout{grid-template-columns:1fr}
            .sidebar{position:sticky;top:0;z-index:20;height:auto;padding:9px 10px;border-right:0;border-bottom:1px solid var(--line);display:flex;gap:5px;overflow-x:auto;white-space:nowrap}
            .sidebar-label,.sidebar-footer{display:none}
            .nav-link{flex:0 0 auto;margin:0;padding:10px 12px;font-size:12px}
            .nav-link.is-active{border-left:0;border-bottom:3px solid var(--gold)}
            .portal-content{padding-top:20px}
        }
        @media(max-width:520px){
            .top-inner{padding:12px}
            .brand img{width:42px;height:42px}
            .brand-name{font-size:12px}
            .brand-sub{font-size:10px}
            .portal-content{padding:16px 12px 35px}
            .welcome-panel{display:block}
            .welcome-panel>.muted{margin-top:10px}
        }

        @media(max-width:800px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.student-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.top-inner{padding:14px 16px}.welcome{display:none}}
        @media(max-width:520px){main{padding:0 13px 35px;margin:20px auto}.top-inner{align-items:flex-start}.brand img{width:45px;height:45px}.brand-name{font-size:13px}.brand-sub{font-size:10px}.top-actions .btn{padding:9px 10px;font-size:12px}.intro{display:block}.stats{gap:9px}.stat{padding:13px}.stat-value{font-size:21px}.student-card{padding:14px}.student-head{display:block}.student-link{margin-top:12px}.student-stats{gap:7px}.mini{padding:10px}.mini strong{font-size:15px}}
        @media print{body{background:white}.topbar .top-actions,.student-link,.no-print{display:none!important}main{max-width:none;margin:10px auto;padding:0}.stat,.student-card{box-shadow:none;break-inside:avoid}.student-card{break-inside:avoid}footer{display:none}}
    </style>
</head>
<body>
<header class="topbar portal-topbar">
    <div class="top-inner">
        <div class="brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="Madrasaa Ifaa Islaamaa logo">
            <div><div class="brand-name">MADRASAA IFAA ISLAAMAA</div><div class="brand-sub">Parent Portal · School Management System</div></div>
        </div>
        <div class="top-actions">
            <div class="welcome">Welcome, <strong>{{ $parent->user->name }}</strong></div>
            <form method="post" action="{{ route('parent.logout') }}">@csrf<button class="btn btn-outline" type="submit">Sign out</button></form>
        </div>
    </div>
</header>

<div class="portal-layout">
    <aside class="sidebar" aria-label="Parent navigation">
        <div class="sidebar-label">Parent menu</div>
         <a class="nav-link is-active" href="#overview" data-page-link="overview">
            <span class="nav-icon">⌂</span>Dashboard
        </a>
        <a class="nav-link" href="{{ route('school-profile.show') }}">
            <span class="nav-icon">🏫</span>School Profile
        </a>
       
        <a class="nav-link" href="#children" data-page-link="children">
            <span class="nav-icon">♧</span>My Children
        </a>
        <div class="sidebar-footer">
            <strong>Madrasaa Ifaa Islaamaa</strong><br>
            Parent Portal · Family account
        </div>
    </aside>

    <main class="portal-content">
    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif

    <section class="portal-page is-active" data-page="overview">
    <div class="welcome-panel">
        <div><div class="eyebrow">Parent overview</div><h1>Family Dashboard</h1><div class="muted">Welcome, {{ $parent->user->name }}. View your family's academic and fee summary.</div></div>
        <div class="muted">{{ now()->format('l, d F Y') }}</div>
    </div>
    @php
        $studentsCount = $parent->students->count();
        $allInvoices = $parent->students->flatMap(fn ($student) => $student->feeInvoices);
        $allAllocations = $allInvoices->flatMap(fn ($invoice) => $invoice->payments->flatMap(fn ($payment) => $payment->allocations));
        $totalPaid = (float) $allAllocations->sum('amount');
        $totalOutstanding = 0;
        foreach ($allInvoices as $invoice) {
            $invoiceAllocations = $invoice->payments->flatMap(fn ($payment) => $payment->allocations);
            $registrationPaidForInvoice = (float) $invoiceAllocations->where('component', 'registration')->sum('amount');
            $monthlyPaidForInvoice = (float) $invoiceAllocations->where('component', 'monthly')->sum('amount');
            $totalOutstanding += max(0, (float) $invoice->registration_fee_amount - $registrationPaidForInvoice);
            $totalOutstanding += max(0, (float) $invoice->fee_amount - (float) $invoice->credit_applied - $monthlyPaidForInvoice);
        }
        $totalCredit = (float) $parent->students->flatMap(fn ($student) => $student->feeCredits)->sum('remaining_amount');
    @endphp

    <div class="stats">
        <div class="stat"><div class="stat-label">LINKED CHILDREN</div><div class="stat-value">{{ $studentsCount }}</div><div class="stat-note">Students connected to this account</div></div>
        <div class="stat"><div class="stat-label">TOTAL PAID</div><div class="stat-value">{{ number_format($totalPaid, 2) }}</div><div class="stat-note">Recorded payment allocations · ETB</div></div>
        <div class="stat"><div class="stat-label">TOTAL OUTSTANDING</div><div class="stat-value">{{ number_format($totalOutstanding, 2) }}</div><div class="stat-note">Registration and monthly fees · ETB</div></div>
        <div class="stat"><div class="stat-label">AVAILABLE CREDIT</div><div class="stat-value">{{ number_format($totalCredit, 2) }}</div><div class="stat-note">Unused student fee credit · ETB</div></div>
    </div>

    </section>

    <section class="portal-page" data-page="children">
    <div class="welcome-panel">
        <div><div class="eyebrow">Family information</div><h1>My Children</h1><div class="muted">View each child's academic details and fee invoices.</div></div>
        <div class="count">{{ $studentsCount }} {{ $studentsCount === 1 ? 'child' : 'children' }}</div>
    </div>
    <div class="section-heading"><h2>Your children</h2><span class="count">{{ $studentsCount }} {{ $studentsCount === 1 ? 'child' : 'children' }}</span></div>

    @forelse($parent->students as $student)
        @php
            $enrollment = $student->academicEnrollments->first();
            $invoices = $student->feeInvoices->sortByDesc('billing_month');
            $studentAllocations = $invoices->flatMap(fn ($invoice) => $invoice->payments->flatMap(fn ($payment) => $payment->allocations));
            $studentPaid = (float) $studentAllocations->sum('amount');
            $studentOutstanding = 0;
            foreach ($invoices as $invoice) {
                $allocations = $invoice->payments->flatMap(fn ($payment) => $payment->allocations);
                $regPaid = (float) $allocations->where('component', 'registration')->sum('amount');
                $monthPaid = (float) $allocations->where('component', 'monthly')->sum('amount');
                $studentOutstanding += max(0, (float) $invoice->registration_fee_amount - $regPaid);
                $studentOutstanding += max(0, (float) $invoice->fee_amount - (float) $invoice->credit_applied - $monthPaid);
            }
            $studentCredit = (float) $student->feeCredits->sum('remaining_amount');
        @endphp
        <article class="student-card">
            <div class="student-head">
                <div>
                    <a class="student-name" href="{{ route('parent.children.show', $student) }}">{{ $student->full_name }}</a>
                    <div class="student-meta">
                        Admission No: {{ $student->admission_number }}
                        @if($enrollment)
                            · {{ $enrollment->grade?->name ?? 'Grade not assigned' }}
                            · Section {{ $enrollment->section?->name ?? '—' }}
                            · {{ $enrollment->academicYear?->name ?? 'Academic year not assigned' }}
                        @else
                            · No completed academic enrollment yet
                        @endif
                    </div>
                </div>
                <a class="btn btn-gold student-link" href="{{ route('parent.children.show', $student) }}">View details →</a>
            </div>

            <div class="student-stats">
                <div class="mini"><span>TOTAL PAID (ETB)</span><strong>{{ number_format($studentPaid, 2) }}</strong></div>
                <div class="mini"><span>OUTSTANDING (ETB)</span><strong>{{ number_format($studentOutstanding, 2) }}</strong></div>
                <div class="mini"><span>AVAILABLE CREDIT (ETB)</span><strong>{{ number_format($studentCredit, 2) }}</strong></div>
                <div class="mini"><span>INVOICES</span><strong>{{ $invoices->count() }}</strong></div>
            </div>

            <div class="fee-title">Recent fee invoices</div>
            @if($invoices->isEmpty())
                <div class="muted">No fee invoices have been generated for this student yet.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Billing month</th><th>Registration fee</th><th>Monthly fee</th><th>Credit applied</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach($invoices->take(4) as $invoice)
                            <tr>
                                <td>{{ $invoice->billing_month?->format('M Y') ?? '—' }}</td>
                                <td>{{ number_format((float) $invoice->registration_fee_amount, 2) }}</td>
                                <td>{{ number_format((float) $invoice->fee_amount, 2) }}</td>
                                <td>{{ number_format((float) $invoice->credit_applied, 2) }}</td>
                                <td><span class="status status-{{ in_array($invoice->status, ['paid','partial','unpaid'], true) ? $invoice->status : 'other' }}">{{ ucfirst($invoice->status) }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>
    @empty
        <div class="empty">No student is linked to this parent account yet. Please contact the school administrator.</div>
    @endforelse
    </section>
    </main>
</div>
<footer>Madrasaa Ifaa Islaamaa · Parent Portal</footer>

<script>
(() => {
    const links = [...document.querySelectorAll('[data-page-link]')];
    const pages = [...document.querySelectorAll('[data-page]')];

    function showPage(name, updateUrl = true) {
        const selected = pages.some(page => page.dataset.page === name)
            ? name
            : 'overview';

        pages.forEach(page => {
            page.classList.toggle('is-active', page.dataset.page === selected);
        });

        links.forEach(link => {
            const active = link.dataset.pageLink === selected;
            link.classList.toggle('is-active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

        if (updateUrl) {
            history.replaceState(null, '', '#' + selected);
        }
    }

    links.forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            showPage(link.dataset.pageLink);
        });
    });

    window.addEventListener('popstate', () => {
        showPage(window.location.hash.slice(1), false);
    });

    showPage(window.location.hash.slice(1), false);
})();
</script>
</body>
</html>

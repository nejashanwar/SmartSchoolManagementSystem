<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Official Report Card · {{ $card['student']->full_name }}</title>

    <style>
        :root {
            --navy: #172f50;
            --navy-light: #244b73;
            --gold: #c69b42;
            --gold-soft: #fbf5e7;
            --text: #243247;
            --muted: #64748b;
            --border: #d8e0e9;
            --light: #f3f6fa;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 25px;
            background: #e9edf3;
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
        }

        .report {
            max-width: 1100px;
            margin: auto;
            padding: 28px;
            background: #fff;
            border: 1px solid #d5dce5;
            border-top: 7px solid var(--navy);
            box-shadow: 0 8px 28px #172f5015;
        }

        .actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .actions a {
            color: var(--navy);
            font-weight: 700;
            text-decoration: none;
        }

        .actions button {
            padding: 10px 18px;
            border: 0;
            border-radius: 6px;
            background: var(--navy);
            color: #fff;
            font-weight: 750;
            cursor: pointer;
        }

        .school-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            padding: 12px 0 18px;
            border-bottom: 3px double var(--gold);
            text-align: center;
        }

        .school-logo {
    width: 76px;
    height: 76px;
    flex: 0 0 76px;
    object-fit: contain;
    object-position: center;
    border-radius: 50%;
    background: #fff;
}

@media print {
    .school-logo {
        width: 65px;
        height: 65px;
        flex-basis: 65px;
    }
}

        .school-title h1 {
            margin: 0;
            color: var(--navy);
            font-family: Georgia, serif;
            font-size: 27px;
            font-weight: 900;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .school-title p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .document-title {
            margin: 17px 0 5px;
            color: var(--navy);
            font-family: Georgia, serif;
            font-size: 21px;
            font-weight: 900;
            text-align: center;
            text-transform: uppercase;
        }

        .document-subtitle {
            margin: 0 0 18px;
            color: var(--gold);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .18em;
            text-align: center;
            text-transform: uppercase;
        }

        .student-information {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0;
            margin: 18px 0;
            border: 1px solid var(--border);
            border-radius: 7px;
            overflow: hidden;
        }

        .info-item {
            min-height: 58px;
            padding: 10px 12px;
            border-right: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .info-item:nth-child(4n) { border-right: 0; }
        .info-item:nth-last-child(-n+4) { border-bottom: 0; }

        .info-item span {
            display: block;
            margin-bottom: 5px;
            color: var(--muted);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .info-item strong {
            color: var(--navy);
            font-size: 13px;
        }

        .section-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 22px 0 10px;
            color: var(--navy);
            font-size: 13px;
            font-weight: 900;
            letter-spacing: .07em;
            text-transform: uppercase;
        }

        .section-heading:after {
            height: 2px;
            flex: 1;
            background: var(--gold);
            content: "";
        }

        .table-wrap { width: 100%; }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid var(--border);
            font-size: 12px;
        }

        thead th {
            padding: 13px 10px;
            border: 1px solid var(--navy);
            background: var(--navy);
            color: #fff;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .045em;
            text-align: center;
            text-transform: uppercase;
        }

        thead th:first-child {
            width: 34%;
            text-align: left;
        }

        tbody td {
            padding: 11px 10px;
            border: 1px solid var(--border);
            color: var(--text);
            text-align: center;
            vertical-align: middle;
        }

        tbody td:first-child {
            color: var(--navy);
            font-weight: 800;
            text-align: left;
        }

        tbody tr:nth-child(even) { background: #f3f6fa; }
        tbody tr:nth-child(odd) { background: #fff; }

        tbody td:last-child {
            background: #fbf5e7;
            color: var(--navy);
            font-weight: 900;
        }

        .empty-row td {
            padding: 25px;
            color: var(--muted);
            text-align: center !important;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-top: 16px;
        }

        .summary-item {
            min-height: 76px;
            padding: 12px;
            border: 1px solid var(--border);
            border-left: 4px solid var(--navy);
            border-radius: 5px;
            background: var(--light);
        }

        .summary-item.highlight {
            border-left-color: var(--gold);
            background: var(--gold-soft);
        }

        .summary-item span {
            display: block;
            color: var(--muted);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .summary-item strong {
            display: block;
            margin-top: 8px;
            color: var(--navy);
            font-size: 17px;
            font-weight: 900;
        }

        .notice {
            margin-top: 15px;
            padding: 11px 14px;
            border: 1px solid #e9c76e;
            border-left: 4px solid var(--gold);
            border-radius: 5px;
            background: #fff9e9;
            color: #795719;
            font-size: 12px;
        }

        .publication {
            margin-top: 17px;
            color: var(--muted);
            font-size: 11px;
            text-align: right;
        }

        .signature-area {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 28px;
            margin-top: 42px;
            padding-top: 15px;
        }

        .signature-box {
            min-height: 90px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            text-align: center;
        }

        .signature-line {
            width: 85%;
            margin-bottom: 8px;
            border-top: 1px solid #64748b;
        }

        .signature-box strong {
            color: var(--navy);
            font-size: 11px;
            text-transform: uppercase;
        }

        .signature-box span {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
        }

        .stamp-area {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 105px;
            height: 75px;
            margin: 0 auto 5px;
            border: 2px dashed #b8a16f;
            border-radius: 8px;
            color: #a18a5c;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .08em;
            text-align: center;
            text-transform: uppercase;
        }

        .footer {
            margin-top: 25px;
            padding-top: 10px;
            border-top: 2px solid var(--gold);
            color: var(--muted);
            font-size: 10px;
            text-align: center;
        }

        @media(max-width:750px) {
            body { padding: 8px; }
            .report { padding: 15px; }
            .school-title h1 { font-size: 19px; }
            .student-information { grid-template-columns: repeat(2, 1fr); }
            .info-item:nth-child(4n) { border-right: 1px solid var(--border); }
            .info-item:nth-child(2n) { border-right: 0; }
            .info-item:nth-last-child(-n+4) { border-bottom: 1px solid var(--border); }
            .info-item:nth-last-child(-n+2) { border-bottom: 0; }
            .summary-grid { grid-template-columns: repeat(2, 1fr); }
            .table-wrap { overflow-x: auto; }
            table { min-width: 600px; }
        }

        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        @media print {
            body {
                padding: 0;
                background: #fff;
                font-size: 11px;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .report {
                max-width: none;
                padding: 0;
                border: 0;
                border-top: 5px solid var(--navy);
                box-shadow: none;
            }

            .actions { display: none; }

            .school-header { padding: 7px 0 12px; }
            .school-mark { width: 55px; height: 55px; flex-basis: 55px; }
            .school-title h1 { font-size: 23px; }
            .document-title { margin-top: 10px; font-size: 18px; }
            .student-information { margin: 12px 0; }
            .info-item { min-height: 48px; padding: 7px 10px; }
            .section-heading { margin-top: 14px; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
            .summary-item { min-height: 65px; }
            .signature-area { margin-top: 25px; }
            .notice { background: #fff9e9 !important; }
        }
    </style>
</head>

<body>
<main class="report">

    <div class="actions">
        <a href="{{ auth()->user()->hasRole('PARENT') ? route('parent.children.show', $card['student']) : route('student.dashboard') }}">
            ← Back
        </a>
        <button type="button" onclick="window.print()">Print report card</button>
    </div>

    <header class="school-header">
       <img
    src="{{ asset('images/logo.jpg') }}"
    alt="Madrasaa Ifaa Islaamaa Logo"
    class="school-logo"
>
        <div class="school-title">
            <h1>Madrasaa Ifaa Islaamaa</h1>
            <p>Knowledge · Character · Excellence</p>
        </div>
    </header>

    <h2 class="document-title">Official Student Report Card</h2>
    <p class="document-subtitle">
        Academic Performance Record · {{ $card['exam']->academicYear?->name ?? 'Academic Year' }}
    </p>

    <div class="student-information">
        <div class="info-item">
            <span>Student name</span>
            <strong>{{ $card['student']->full_name }}</strong>
        </div>
        <div class="info-item">
            <span>Admission number</span>
            <strong>{{ $card['student']->admission_number }}</strong>
        </div>
        <div class="info-item">
            <span>Grade</span>
            <strong>{{ $card['exam']->section?->grade?->name ?? $card['student']->grade?->name ?? '—' }}</strong>
        </div>
        <div class="info-item">
            <span>Section</span>
            <strong>{{ $card['exam']->section?->name ?? '—' }}</strong>
        </div>
        <div class="info-item">
            <span>Academic year</span>
            <strong>{{ $card['exam']->academicYear?->name ?? '—' }}</strong>
        </div>
        <div class="info-item">
            <span>Semester 1</span>
            <strong>{{ $card['firstSemesterLabel'] }}</strong>
        </div>
        <div class="info-item">
            <span>Semester 2</span>
            <strong>{{ $card['secondSemesterLabel'] }}</strong>
        </div>
        <div class="info-item">
            <span>Report status</span>
            <strong>{{ $card['isComplete'] ? 'Complete' : 'Partial' }}</strong>
        </div>
    </div>

    @if (! $card['isComplete'] && $card['secondSemesterResult'])
        <div class="notice">
            This cumulative report card will be complete after Semester 1 results have also been approved and published.
        </div>
    @endif

    <h3 class="section-heading">Subject performance</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>{{ $card['firstSemesterLabel'] }}</th>
                    <th>{{ $card['secondSemesterLabel'] }}</th>
                    <th>Cumulative Average</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($card['subjects'] as $subject)
                    <tr>
                        <td>{{ $subject['name'] }}</td>
                        <td>{{ $subject['semester1'] !== null ? number_format($subject['semester1'], 2) : '—' }}</td>
                        <td>{{ $subject['semester2'] !== null ? number_format($subject['semester2'], 2) : '—' }}</td>
                        <td>{{ $subject['cumulative'] !== null ? number_format($subject['cumulative'], 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="4">No subject marks are available.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="section-heading">Examination summary</h3>

    <div class="summary-grid">
        <div class="summary-item">
            <span>{{ $card['firstSemesterLabel'] }} total</span>
            <strong>
                {{ $card['firstSemesterResult'] ? number_format((float) $card['firstSemesterResult']->total_marks, 2).' / '.number_format((float) $card['firstSemesterResult']->maximum_marks, 2) : '—' }}
            </strong>
        </div>

        <div class="summary-item">
            <span>{{ $card['firstSemesterLabel'] }} average</span>
            <strong>
                {{ $card['firstSemesterResult'] ? number_format((float) $card['firstSemesterResult']->average_percentage, 2).'%' : '—' }}
            </strong>
        </div>

        <div class="summary-item">
            <span>{{ $card['firstSemesterLabel'] }} rank</span>
            <strong>{{ $card['firstSemesterResult']?->section_rank ? '#'.$card['firstSemesterResult']->section_rank : '—' }}</strong>
        </div>

        <div class="summary-item">
            <span>{{ $card['secondSemesterLabel'] }} total</span>
            <strong>
                {{ $card['secondSemesterResult'] ? number_format((float) $card['secondSemesterResult']->total_marks, 2).' / '.number_format((float) $card['secondSemesterResult']->maximum_marks, 2) : '—' }}
            </strong>
        </div>

        <div class="summary-item">
            <span>{{ $card['secondSemesterLabel'] }} average</span>
            <strong>
                {{ $card['secondSemesterResult'] ? number_format((float) $card['secondSemesterResult']->average_percentage, 2).'%' : '—' }}
            </strong>
        </div>

        <div class="summary-item">
            <span>{{ $card['secondSemesterLabel'] }} rank</span>
            <strong>{{ $card['secondSemesterResult']?->section_rank ? '#'.$card['secondSemesterResult']->section_rank : '—' }}</strong>
        </div>

        <div class="summary-item highlight">
            <span>Cumulative average</span>
            <strong>{{ $card['isComplete'] ? number_format((float) $card['cumulativeAverage'], 2).'%' : '—' }}</strong>
        </div>

        <div class="summary-item highlight">
            <span>Cumulative rank</span>
            <strong>{{ $card['isComplete'] && $card['cumulativeRank'] ? '#'.$card['cumulativeRank'] : '—' }}</strong>
        </div>
    </div>

    <p class="publication">
        Published: {{ $card['publishedAt']?->format('F j, Y') ?? '—' }}
    </p>

    <div class="signature-area">
        <div class="signature-box">
            <div class="signature-line"></div>
            <strong>Class Teacher</strong>
            <span>Signature and date</span>
        </div>

        <div class="signature-box">
            <div class="stamp-area">Official School Stamp</div>
            <strong>School Stamp</strong>
        </div>

        <div class="signature-box">
            <div class="signature-line"></div>
            <strong>School Director</strong>
            <span>Signature and date</span>
        </div>
    </div>

    <footer class="footer">
        Madrasaa Ifaa Islaamaa · Official Academic Report · Keep this document for your records
    </footer>

</main>
</body>
</html>
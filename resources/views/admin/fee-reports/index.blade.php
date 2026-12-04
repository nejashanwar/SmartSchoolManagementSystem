<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fee Management Reports</title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; margin: 25px; background: #f8fafc; }
        .container { max-width: 1400px; margin: auto; background: white; padding: 25px; border-radius: 10px; }
        h1 { margin-top: 0; }
        .filters { display: grid; grid-template-columns: repeat(auto-fit,minmax(180px,1fr)); gap: 14px; margin-bottom: 20px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; }
        input, select { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; }
        button, .btn { display: inline-block; padding: 10px 16px; border: 0; border-radius: 6px; background: #b7791f; color: white; text-decoration: none; cursor: pointer; margin: 4px 5px 4px 0; }
        .secondary { background: #475569; }
        .summary { margin: 18px 0; padding: 16px; background: #f1f5f9; border-radius: 8px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; white-space: nowrap; }
        th { background: #f1f5f9; }
        .empty { text-align: center; padding: 25px; color: #64748b; }
        .actions { margin: 15px 0; }
        @media print {
            body { margin: 0; background: white; }
            .container { max-width: none; padding: 0; }
            .no-print, form, .actions { display: none !important; }
            table { font-size: 11px; }
            th, td { padding: 6px; }
            .summary { border: 1px solid #aaa; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Madrasa Ifaa Islaamaa</h1>
    <h2>Fee Management Reports</h2>

    <form method="GET" action="{{ route('admin.fee-reports') }}">
        <div class="filters">
            <div>
                <label for="report">Report Type</label>
                <select name="report" id="report">
                    @foreach($reportTypes as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['report'] ?? 'daily_collection') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="from">From</label>
                <input type="date" name="from" id="from" value="{{ $filters['from'] ?? '' }}">
            </div>

            <div>
                <label for="until">Until</label>
                <input type="date" name="until" id="until" value="{{ $filters['until'] ?? '' }}">
            </div>

            <div>
                <label for="academic_year_id">Academic Year</label>
                <select name="academic_year_id" id="academic_year_id">
                    <option value="">All academic years</option>
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((string)($filters['academic_year_id'] ?? '') === (string)$year->id)>
                            {{ $year->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="student_id">Student</label>
                <select name="student_id" id="student_id">
                    <option value="">All students</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" @selected((string)($filters['student_id'] ?? '') === (string)$student->id)>
                            {{ $student->full_name }} ({{ $student->admission_number }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="payment_method">Payment Method</label>
                <select name="payment_method" id="payment_method">
                    <option value="">All methods</option>
                    @foreach(['cash', 'bank_transfer', 'mobile_money', 'card_other'] as $method)
                        <option value="{{ $method }}" @selected(($filters['payment_method'] ?? '') === $method)>
                            {{ ucwords(str_replace('_', ' ', $method)) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <button type="submit">Generate Report</button>
        <a class="btn secondary" href="{{ route('admin.fee-reports') }}">Clear Filters</a>
    </form>

    <div class="actions no-print">
        <button type="button" onclick="window.print()">Print / Save PDF</button>
        <a class="btn" href="{{ $excelUrl }}">Download Excel</a>
    </div>

    <div class="summary">
        <strong>Report:</strong> {{ $reportTypes[$filters['report']] ?? 'Daily Collection' }}
        <br>
        <strong>Generated:</strong> {{ $generatedAt->format('d M Y, h:i A') }}
        <br>
        <strong>Total:</strong> {{ number_format((float)$total, 2) }}
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    @foreach($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($headers) }}" class="empty">
                            No records found for the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="no-print" style="margin-top:25px;color:#64748b;font-size:13px">
        Note: PDF can be saved using the browser print dialog. Choose "Save as PDF".
    </p>
</div>
</body>
</html>

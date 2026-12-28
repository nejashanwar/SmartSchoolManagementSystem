
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student portal · {{ $student->full_name }}</title>
       
<style>
    * { box-sizing: border-box; }
    html { scroll-behavior: auto; }

    :root {
        --brand-navy: #172b4d;
        --brand-navy-dark: #10213d;
        --brand-gold: #d5a83b;
        --brand-text: #26364d;
        --brand-muted: #7b8799;
        --brand-border: #e5eaf1;
        --brand-light: #f4f6fa;
    }

    body {
        font-family: Inter, ui-sans-serif, system-ui, -apple-system,
            BlinkMacSystemFont, "Segoe UI", sans-serif;
        background: var(--brand-light);
        color: #172033;
        margin: 0;
    }

    /* TOP BAR */
    .topbar {
        position: sticky;
        top: 0;
        z-index: 30;
        min-height: 72px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .75rem 1.5rem;
        background: var(--brand-navy);
        border-bottom: 3px solid var(--brand-gold);
        box-shadow: 0 4px 14px #10213d20;
    }

    .brand {
        display: flex;
        align-items: center;
        gap: .8rem;
    }

    .brand-mark {
        display: grid;
        place-items: center;
        width: 43px;
        height: 43px;
        border-radius: 12px;
        background: var(--brand-gold);
        color: var(--brand-navy-dark);
        font-weight: 900;
        font-size: 1.1rem;
    }

    .brand p {
        margin: 0;
        color: #d5deeb;
        font-size: .75rem;
    }

    .brand h1 {
        margin: .15rem 0 0;
        color: #fff;
        font-size: 1rem;
        font-weight: 800;
    }

    .top-actions {
        display: flex;
        align-items: center;
        gap: .85rem;
    }

    .student-name {
        color: #fff;
        font-size: .88rem;
        font-weight: 650;
    }

    .avatar-photo,
    .avatar-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--brand-gold);
    }

    .avatar-placeholder {
        display: grid;
        place-items: center;
        background: #fff;
        color: var(--brand-navy);
        font-weight: 850;
    }

    button {
        background: var(--brand-gold);
        color: var(--brand-navy-dark);
        border: 0;
        border-radius: 8px;
        padding: .65rem 1rem;
        font-weight: 800;
        cursor: pointer;
    }

    button:hover {
        background: #e8bd58;
    }

    /* MAIN LAYOUT */
    .portal-layout {
        display: grid;
        grid-template-columns: 260px minmax(0, 1fr);
        min-height: calc(100vh - 72px);
    }

    /* SIDEBAR NAVIGATION */
    .sidebar {
        position: sticky;
        top: 72px;
        align-self: start;
        height: calc(100vh - 72px);
        overflow-y: auto;
        padding: 1.15rem .9rem;
        background: var(--brand-navy-dark);
        border-right: 1px solid #263c5e;
    }

    .nav-label {
        margin: 1.15rem .7rem .5rem;
        color: #aebbd0;
        font-size: .68rem;
        font-weight: 850;
        letter-spacing: .1em;
        text-transform: uppercase;
    }

    .nav-label:first-child {
        margin-top: .3rem;
    }

    .nav-link {
        position: relative;
        display: flex;
        align-items: center;
        gap: .75rem;
        margin: .22rem 0;
        padding: .76rem .8rem;
        border: 1px solid transparent;
        border-radius: 9px;
        color: #d8e1ef;
        text-decoration: none;
        font-size: .87rem;
        font-weight: 550;
        transition: background .2s ease, color .2s ease,
            border-color .2s ease;
    }

    .nav-link:hover,
    .nav-link:focus {
        background: #263d61;
        color: #fff;
        border-color: #3a5278;
    }

    .nav-link[aria-current="page"] {
        background: var(--brand-gold);
        color: var(--brand-navy-dark);
        border-color: var(--brand-gold);
        font-weight: 850;
        box-shadow: 0 3px 10px #0002;
    }

    .nav-icon {
        display: grid;
        place-items: center;
        flex: 0 0 27px;
        width: 27px;
        height: 27px;
        border-radius: 7px;
        background: #ffffff12;
        color: #e7bd5d;
        font-size: 1rem;
        font-weight: 800;
    }

    .nav-link[aria-current="page"] .nav-icon {
        background: #172b4d18;
        color: var(--brand-navy-dark);
    }

    .nav-link small {
        display: block;
        margin-top: .18rem;
        color: #aebbd0;
        font-size: .7rem;
    }

    .nav-link[aria-current="page"] small {
        color: #35445c;
    }

    .sidebar-empty {
        padding: .4rem .7rem;
        color: #aebbd0;
        font-size: .8rem;
    }

    /* CONTENT */
    .content {
        min-width: 0;
        max-width: none;
        padding: 1.5rem;
        background: var(--brand-light);
    }

    .welcome {
        display: flex;
        justify-content: space-between;
        align-items: end;
        gap: 1rem;
        margin: 0 0 1rem;
    }

    .welcome h2 {
        margin: 0;
        font-size: 1.45rem;
        color: var(--brand-navy);
    }

    .welcome p {
        margin: .3rem 0 0;
        color: var(--brand-muted);
        font-size: .9rem;
    }

    .card {
        margin-top: 1rem;
        padding: 1.35rem 1.5rem;
        border: 1px solid var(--brand-border);
        border-radius: 13px;
        background: #fff;
        box-shadow: 0 4px 15px #1720330a;
    }

    .card h2 {
        margin: 0 0 1rem;
        color: var(--brand-navy);
        font-size: 1.04rem;
        font-weight: 850;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
    }

    .profile-grid dt {
        color: var(--brand-muted);
        font-size: .78rem;
    }

    .profile-grid dd {
        margin: .25rem 0 0;
        color: var(--brand-text);
        font-weight: 700;
    }

    .notice {
        color: #63718a;
    }

    .status {
        margin: 0 0 1rem;
        padding: .8rem 1rem;
        border: 1px solid #bbebce;
        border-radius: 9px;
        background: #edfff3;
        color: #167344;
    }

    .metric {
        color: #244b93;
        font-weight: 800;
    }

    /* TABLES - TEACHER DASHBOARD STYLE */
    .content table {
        width: 100%;
        min-width: 700px;
        border-collapse: separate;
        border-spacing: 0;
        color: var(--brand-text);
        font-size: .84rem;
        text-align: left;
    }

    .content table thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        padding: .9rem .8rem;
        background: var(--brand-navy);
        color: #fff;
        font-size: .72rem;
        font-weight: 850;
        letter-spacing: .045em;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .content table thead th:first-child {
        border-radius: 7px 0 0 0;
    }

    .content table thead th:last-child {
        border-radius: 0 7px 0 0;
    }

    .content table tbody td {
        padding: .8rem;
        border-bottom: 1px solid var(--brand-border);
        color: var(--brand-text);
        vertical-align: middle;
        line-height: 1.5;
    }

    .content table tbody tr:nth-child(even) {
        background: #f8fafc;
    }

    .content table tbody tr:hover {
        background: #fff8e8;
    }

    .content div[style*="overflow-x:auto"] {
        max-width: 100%;
        overflow-x: auto;
        border-radius: 8px;
    }

    .content a {
        color: #244b93;
    }

    /* PROFILE SETTINGS */
    .profile-photo-box {
        display: flex;
        align-items: center;
        gap: 1.2rem;
        flex-wrap: wrap;
        margin-bottom: 1.5rem;
        padding: 1rem;
        background: #f6f8fb;
        border: 1px solid var(--brand-border);
        border-radius: 12px;
    }

    .profile-photo-large {
        width: 92px;
        height: 92px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid var(--brand-gold);
    }

    .profile-form {
        max-width: 650px;
    }

    .profile-form label {
        display: block;
        margin: .8rem 0 .35rem;
        color: #59677d;
        font-size: .82rem;
        font-weight: 750;
    }

    .profile-form input {
        width: 100%;
        padding: .75rem;
        border: 1px solid #dce2eb;
        border-radius: 8px;
        font: inherit;
    }

    .profile-form input:focus {
        outline: 2px solid #c6d7fa;
        border-color: #244b93;
    }

    .profile-form button {
        margin-top: .9rem;
    }

    .secondary-button {
        background: #64748b;
    }

    .danger-button {
        background: #b42318;
    }

    .form-error {
        color: #b42318;
        font-size: .82rem;
        margin-top: .3rem;
    }

    .readonly-note {
        color: #728097;
        font-size: .85rem;
        line-height: 1.6;
    }

    /* RESPONSIVE */
    @media (max-width: 900px) {
        .portal-layout {
            grid-template-columns: 1fr;
        }

        .sidebar {
            position: sticky;
            top: 72px;
            z-index: 20;
            width: 100%;
            height: auto;
            max-height: 110px;
            display: flex;
            align-items: center;
            gap: .3rem;
            overflow-x: auto;
            overflow-y: hidden;
            padding: .5rem .75rem;
            border-right: 0;
            border-bottom: 2px solid var(--brand-gold);
        }

        .nav-label,
        .sidebar-empty {
            display: none;
        }

        .nav-link {
            flex: 0 0 auto;
            margin: 0;
            padding: .62rem .75rem;
            white-space: nowrap;
        }

        .nav-icon {
            flex: 0 0 24px;
            width: 24px;
            height: 24px;
        }

        .nav-link small {
            display: none;
        }

        .content {
            padding: 1rem;
        }
    }

    @media (max-width: 620px) {
        .topbar {
            min-height: 62px;
            padding: .6rem .8rem;
        }

        .brand-mark {
            width: 36px;
            height: 36px;
        }

        .brand p {
            font-size: .68rem;
        }

        .brand h1 {
            font-size: .9rem;
        }

        .student-name {
            display: none;
        }

        .portal-layout {
            min-height: calc(100vh - 62px);
        }

        .sidebar {
            top: 62px;
        }

        .content {
            padding: .75rem;
        }

        .welcome {
            align-items: flex-start;
        }

        .welcome h2 {
            font-size: 1.2rem;
        }

        .card {
            padding: 1rem;
            margin-top: .75rem;
        }

        .profile-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>
</head>
<body>
<header class="topbar">
    <div class="brand"><span class="brand-mark">M</span><div><p>Madrasaa Ifaa Islaamaa</p><h1>Student portal</h1></div></div>
    <div class="top-actions">
    @if ($student->photo_path)
        <img class="avatar-photo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($student->photo_path) }}" alt="Student profile photo">
    @else
        <span class="avatar-placeholder">{{ strtoupper(substr($student->full_name, 0, 1)) }}</span>
    @endif
    <span class="student-name">{{ $student->full_name }}</span>
    <form method="post" action="{{ route('student.logout') }}">@csrf<button type="submit">Sign out</button></form>
</div>
</header>

<div class="portal-layout">
    <aside class="sidebar" aria-label="Student navigation">
        <div class="nav-label">Student menu</div>
           <a class="nav-link" href="#student-overview" data-page-link="student-overview"><span class="nav-icon">⌂</span>Overview</a>
        <a class="nav-link" href="{{ route('school-profile.show') }}">
            <span class="nav-icon">🏫</span>School Profile
        </a>
<a class="nav-link" href="#student-profile" data-page-link="student-profile">
    <span class="nav-icon">⚙</span>My Profile & Settings
</a>
     
        <a class="nav-link" href="#student-subjects" data-page-link="student-subjects"><span class="nav-icon">▦</span>My subjects</a>
        <a class="nav-link" href="#student-timetable" data-page-link="student-timetable"><span class="nav-icon">▤</span>My Timetable</a>
        <a class="nav-link" href="#student-attendance" data-page-link="student-attendance"><span class="nav-icon">✓</span>Attendance</a>
        <a class="nav-link" href="{{ route('student.attendance') }}"><span class="nav-icon">▤</span>Monthly attendance report</a>
        <a class="nav-link" href="#student-exams" data-page-link="student-exams"><span class="nav-icon">▣</span>Examination schedule</a>
        <a class="nav-link" href="#student-results" data-page-link="student-results"><span class="nav-icon">▥</span>Published results</a>

        @if ($results->isNotEmpty())
            <div class="nav-label">Report cards</div>
            @foreach ($results as $result)
                <a class="nav-link" href="{{ route('student.results.show', $result) }}">
                    <span class="nav-icon">↗</span>
                    <span>{{ $result->exam->name }}<small>{{ $result->published_at?->format('M j, Y') }}</small></span>
                </a>
            @endforeach
        @endif
    </aside>

    <main class="content">
        @if (session('status'))<p class="status" data-page="student-overview" role="status">{{ session('status') }}</p>@endif

        <div class="welcome" data-page="student-overview">
            <div><h2>Welcome, {{ $student->full_name }}</h2><p>Your academic information and school updates.</p></div>
        </div>

        <section class="card" id="student-overview" data-page="student-overview" aria-labelledby="profile-heading">
            <h2 id="profile-heading">Student profile</h2>
            <dl class="profile-grid">
                <div><dt>Admission number</dt><dd>{{ $student->admission_number }}</dd></div>
                <div><dt>Grade</dt><dd>{{ $student->grade->name }}</dd></div>
                <div><dt>Academic year</dt><dd>{{ $student->academicYear->name }}</dd></div>
                <div><dt>Section</dt><dd>{{ $student->section?->name ?? 'Not assigned yet' }}</dd></div>
                <div><dt>Parent/guardian</dt><dd>{{ $student->application->guardian_name }}</dd></div>
                <div><dt>Guardian phone</dt><dd>{{ $student->application->guardian_phone }}</dd></div>
                <div><dt>Application status</dt><dd>{{ ucfirst($student->application->status) }}</dd></div>
            </dl>
        </section>

        <section class="card" id="student-subjects" data-page="student-subjects" aria-labelledby="subjects-heading" hidden>
            <h2 id="subjects-heading">My subjects and teachers</h2>
            <dl class="profile-grid" style="margin:0 0 1.25rem;padding:1rem;background:#f6f8fb;border-radius:10px">
                <div><dt>Student</dt><dd>{{ $student->full_name }}</dd></div>
                <div><dt>Admission ID</dt><dd>{{ $student->admission_number }}</dd></div>
                <div><dt>Academic year</dt><dd>{{ $student->academicYear?->name ?? '—' }}</dd></div>
                <div><dt>Grade</dt><dd>{{ $student->grade?->name ?? '—' }}</dd></div>
                <div><dt>Section</dt><dd>{{ $student->section?->name ?? 'Not assigned' }}</dd></div>
            </dl>
            <p class="notice">Subjects assigned to your section and the teachers responsible for them.</p>
            @if ($subjectAssignments->isEmpty())
                <p class="notice">No subjects have been assigned to your section yet. Please contact the school administrator.</p>
            @else
                <div style="overflow-x:auto"><table><thead><tr><th>Subject</th><th>Subject code</th><th>Teacher</th></tr></thead><tbody>
                    @foreach ($subjectAssignments as $assignment)
                        <tr>
                            <td>{{ $assignment->subject?->name ?? '—' }}</td>
                            <td>{{ $assignment->subject?->code ?? '—' }}</td>
                            <td>{{ $assignment->teacherProfile?->user?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody></table></div>
            @endif
        </section>

        <section class="card" id="student-timetable" data-page="student-timetable" hidden>
            <h2>My published timetable</h2>
            <p class="notice">Your weekly timetable for your latest completed academic enrollment.</p>

            @if (! $currentEnrollment)
                <p class="notice">You do not have a completed academic enrollment yet. Your timetable will appear after your enrollment is completed.</p>
            @else
                <dl class="profile-grid" style="margin:0 0 1.25rem;padding:1rem;background:#f6f8fb;border-radius:10px">
                    <div><dt>Academic year</dt><dd>{{ $currentEnrollment->academicYear?->name ?? '—' }}</dd></div>
                    <div><dt>Grade</dt><dd>{{ $currentEnrollment->grade?->name ?? '—' }}</dd></div>
                    <div><dt>Section</dt><dd>{{ $currentEnrollment->section?->name ?? '—' }}</dd></div>
                </dl>

                @forelse ($publishedTimetables as $timetable)
                    <div style="margin-top:1.25rem;padding:1rem;border:1px solid #e6eaf0;border-radius:10px">
                        <h3 style="margin:.1rem 0 .5rem;color:#1d2b43">
                            {{ $timetable->term?->name ?? 'Term' }}
                            · {{ $timetable->academicYear?->name ?? 'Academic year' }}
                        </h3>

                        @php
                            $periods = $timetable->entries
                                ->groupBy(fn ($entry) => substr((string) $entry->starts_at, 0, 5).'|'.substr((string) $entry->ends_at, 0, 5))
                                ->sortKeys();
                        @endphp

                        <div style="overflow-x:auto">
                            <table style="min-width:850px">
                                <thead>
                                    <tr>
                                        <th>Time / Period</th>
                                        @foreach (\App\Models\TimetableEntry::WEEKDAYS as $dayName)
                                            <th>{{ $dayName }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($periods as $periodKey => $periodEntries)
                                        @php [$startTime, $endTime] = explode('|', $periodKey); @endphp
                                        <tr>
                                            <th>{{ $startTime }} – {{ $endTime }}</th>
                                            @foreach (array_keys(\App\Models\TimetableEntry::WEEKDAYS) as $weekday)
                                                @php $entry = $periodEntries->firstWhere('weekday', (int) $weekday); @endphp
                                                <td>
                                                    @if ($entry)
                                                        <strong>{{ $entry->teacherAssignment?->subject?->name ?? 'Subject' }}</strong>
                                                        <br>
                                                        <span class="notice">{{ $entry->teacherAssignment?->teacherProfile?->user?->name ?? 'Teacher' }}</span>
                                                        @if ($entry->room)
                                                            <br><span class="notice">Room: {{ $entry->room }}</span>
                                                        @endif
                                                    @else
                                                        <span class="notice">—</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <p class="notice">No published timetable is available for your section yet.</p>
                @endforelse
            @endif
        </section>

        <section class="card" id="student-attendance" data-page="student-attendance" hidden>
            <h2>Attendance summary</h2>
            <p class="notice">This month: <span class="metric">{{ $monthlyAttendance['attendance_percentage'] === null ? '—' : $monthlyAttendance['attendance_percentage'].'%' }}</span> attendance across {{ $monthlyAttendance['session_count'] }} completed sessions. <a href="{{ route('student.attendance') }}">View monthly report</a></p>
            @if ($attendanceSummary->isEmpty())
                <p class="notice">Attendance has not been recorded yet.</p>
            @else
                <dl class="profile-grid">@foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'excused' => 'Excused'] as $key => $label)<div><dt>{{ $label }}</dt><dd>{{ $attendanceSummary[$key] ?? 0 }}</dd></div>@endforeach</dl>
            @endif
        </section>

        <section class="card" id="student-exams" data-page="student-exams" hidden>
            <h2>Examination schedule</h2>
            @if ($exams->isEmpty())
                <p class="notice">No examinations are scheduled for your section yet.</p>
            @else
                <div style="overflow-x:auto"><table><thead><tr><th>Exam</th><th>Term</th><th>Date</th><th>Status</th><th>Subjects</th></tr></thead><tbody>
                    @foreach ($exams as $exam)<tr><td>{{ $exam->name }}</td><td>{{ $exam->term?->name ?? '—' }}</td><td>{{ $exam->exam_date?->format('M j, Y') ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $exam->status)) }}</td><td>{{ $exam->subjects->pluck('subject.name')->join(', ') ?: '—' }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>

        <section class="card" id="student-results" data-page="student-results" hidden>
            <h2>Published results</h2>
            @if ($results->isEmpty())
                <p class="notice">No results have been published yet.</p>
            @else
                <div style="overflow-x:auto"><table><thead><tr><th>Examination</th><th>Term</th><th>Total</th><th>Average</th><th>Section rank</th><th>Grade</th><th>Report card</th></tr></thead><tbody>
                    @foreach ($results as $result)<tr><td>{{ $result->exam->name }}</td><td>{{ $result->exam->term?->name ?? '—' }}</td><td>{{ $result->total_marks }}/{{ $result->maximum_marks }}</td><td>{{ $result->average_percentage }}%</td><td>{{ $result->section_rank ?? '—' }}</td><td>{{ $result->grade_label }}</td><td><a href="{{ route('student.results.show',$result) }}">View / print</a></td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
    
        <section class="card" id="student-profile" data-page="student-profile" hidden>
            <h2>My Profile & Settings</h2>
            <p class="notice">Manage your account email and profile photo.</p>

            <div class="profile-photo-box">
                @if ($student->photo_path)
                    <img class="profile-photo-large" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($student->photo_path) }}" alt="Student profile photo">
                @else
                    <span class="avatar-placeholder" style="width:92px;height:92px;font-size:2rem">
                        {{ strtoupper(substr($student->full_name, 0, 1)) }}
                    </span>
                @endif

                <div>
                    <strong>{{ $student->full_name }}</strong>
                    <p class="notice">Profile photo · JPG, PNG or WEBP · Maximum 3 MB</p>

                    <form method="POST" action="{{ route('student.profile.photo.update') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" required>
                        @error('photo')<p class="form-error">{{ $message }}</p>@enderror
                        <button type="submit">Upload photo</button>
                    </form>

                    @if ($student->photo_path)
                        <form method="POST" action="{{ route('student.profile.photo.delete') }}" onsubmit="return confirm('Remove your profile photo?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="danger-button">Remove photo</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="profile-form">
                <h3>Account information</h3>

                <form method="POST" action="{{ route('student.profile.update') }}">
                    @csrf
                    @method('PUT')

                    <label for="student-email">Email address</label>
                    <input id="student-email" type="email" name="email"
                        value="{{ old('email', $student->user?->email) }}"
                        maxlength="255" placeholder="Enter your email address">
                    @error('email')<p class="form-error">{{ $message }}</p>@enderror

                    <button type="submit">Save changes</button>
                </form>
            </div>

            <div class="card" style="margin-top:1.5rem;background:#f9fafc;box-shadow:none">
                <h3 style="margin-top:0">Academic and personal information</h3>
                <p class="readonly-note">These details are managed by the school administration. Contact the school office if any information needs correction.</p>

                <dl class="profile-grid">
                    <div><dt>Full name</dt><dd>{{ $student->full_name }}</dd></div>
                    <div><dt>Admission number</dt><dd>{{ $student->admission_number }}</dd></div>
                    <div><dt>Grade</dt><dd>{{ $student->grade?->name ?? '—' }}</dd></div>
                    <div><dt>Academic year</dt><dd>{{ $student->academicYear?->name ?? '—' }}</dd></div>
                    <div><dt>Section</dt><dd>{{ $student->section?->name ?? 'Not assigned yet' }}</dd></div>
                    <div><dt>Parent/guardian</dt><dd>{{ $student->application?->guardian_name ?? '—' }}</dd></div>
                    <div><dt>Guardian phone</dt><dd>{{ $student->application?->guardian_phone ?? '—' }}</dd></div>
                </dl>
            </div>

            <div style="margin-top:1.5rem">
                <h3>Password and security</h3>
                <p class="notice">Change your password using the secure password page.</p>
                <a href="{{ route('student.password.edit') }}">Change password</a>
            </div>
        </section></main>
</div>
<script>
    (() => {
        const pages = [...document.querySelectorAll('[data-page]')];
        const links = [...document.querySelectorAll('[data-page-link]')];

        function showPage(pageId) {
            const selectedId = pages.some((page) => page.dataset.page === pageId) ? pageId : 'student-overview';
            pages.forEach((page) => { page.hidden = page.dataset.page !== selectedId; });
            links.forEach((link) => {
                if (link.dataset.pageLink === selectedId) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            });
        }

        links.forEach((link) => link.addEventListener('click', (event) => {
            event.preventDefault();
            const pageId = link.dataset.pageLink;
            window.history.pushState({ studentPage: pageId }, '', `#${pageId}`);
            showPage(pageId);
        }));

        window.addEventListener('popstate', () => showPage(window.location.hash.slice(1)));
        showPage(window.location.hash.slice(1));
    })();
</script>
</body>
</html>

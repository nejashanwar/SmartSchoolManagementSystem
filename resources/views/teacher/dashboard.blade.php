<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher dashboard</title>
    <style>
        :root {
            --brand-navy: #14213d;
            --brand-navy-light: #1e335c;
            --brand-gold: #eabf58;
            --brand-gold-dark: #9a6b12;
            --brand-bg: #f3f6fb;
            --brand-white: #ffffff;
            --brand-text: #1e293b;
            --brand-muted: #64748b;
            --brand-border: #e2e8f0;
            --brand-green: #15803d;
            --brand-red: #b91c1c;
        }

        * { box-sizing: border-box; }

        html { scroll-behavior: auto; }

        body {
            margin: 0;
            padding: 0;
            background: var(--brand-bg);
            color: var(--brand-text);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system,
                BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* Top brand bar */
        .portal-topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            min-height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.2rem;
            padding: .75rem 2rem;
            background: #fff;
            border-bottom: 1px solid var(--brand-border);
            box-shadow: 0 4px 18px rgba(15, 23, 42, .06);
        }

        .portal-brand {
            display: flex;
            align-items: center;
            gap: .9rem;
            min-width: 0;
        }

        .portal-brand-mark {
            display: grid;
            place-items: center;
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            border-radius: 14px;
            background: linear-gradient(145deg, var(--brand-navy), #294675);
            color: var(--brand-gold);
            border: 2px solid rgba(234, 191, 88, .65);
            font-size: 1rem;
            font-weight: 900;
            letter-spacing: -.04em;
            box-shadow: 0 5px 13px rgba(20, 33, 61, .2);
        }

        .portal-brand p {
            margin: 0;
            color: var(--brand-gold-dark);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        .portal-brand h1 {
            margin: .12rem 0 0;
            color: var(--brand-navy);
            font-size: 1.12rem;
            line-height: 1.3;
            font-weight: 850;
            letter-spacing: -.025em;
        }

        .portal-top-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .85rem;
        }

        .portal-top-actions form { margin: 0; }

        .teacher-profile {
            display: flex;
            align-items: center;
            gap: .7rem;
            padding: .38rem .8rem .38rem .42rem;
            border: 1px solid var(--brand-border);
            border-radius: 999px;
            background: #f8fafc;
        }

        .profile-avatar {
            display: grid;
            place-items: center;
            width: 39px;
            height: 39px;
            flex: 0 0 39px;
            border-radius: 50%;
            background: var(--brand-navy);
            color: var(--brand-gold);
            font-size: 1rem;
            font-weight: 850;
            text-transform: uppercase;
        }

        .profile-meta { min-width: 0; }

        .teacher-name {
            display: block;
            max-width: 190px;
            overflow: hidden;
            color: var(--brand-navy);
            font-size: .85rem;
            font-weight: 800;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .profile-role {
            display: block;
            color: var(--brand-muted);
            font-size: .7rem;
            font-weight: 650;
        }

        .logout-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .45rem;
            min-height: 42px;
            padding: .62rem 1rem;
            border: 1px solid #fee2e2;
            border-radius: 10px;
            background: #fff5f5;
            color: #b42318;
            font-size: .82rem;
            font-weight: 800;
            transition: .2s ease;
        }

        .logout-button:hover {
            background: #b42318;
            color: #fff;
            border-color: #b42318;
            transform: translateY(-1px);
        }

        /* Main layout and navigation */
        .portal-layout {
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            min-height: calc(100vh - 76px);
        }

        .sidebar {
            position: sticky;
            top: 76px;
            height: calc(100vh - 76px);
            overflow-y: auto;
            padding: 1.35rem .9rem;
            background: linear-gradient(180deg, var(--brand-navy) 0%, #101a30 100%);
            border-right: 1px solid #263858;
            scrollbar-width: thin;
            scrollbar-color: #526486 transparent;
        }

        .sidebar-label {
            margin: 1.35rem .75rem .55rem;
            color: #d9b65e;
            font-size: .67rem;
            font-weight: 850;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        .sidebar-label:first-child { margin-top: .2rem; }

        .nav-link {
            position: relative;
            display: block;
            margin: .22rem 0;
            padding: .78rem .85rem;
            border: 1px solid transparent;
            border-radius: 10px;
            color: #e5eaf3;
            text-decoration: none;
            font-size: .86rem;
            font-weight: 650;
            line-height: 1.45;
            transition: background .2s ease, color .2s ease, transform .2s ease;
        }

        .nav-link:hover,
        .nav-link:focus-visible {
            outline: none;
            background: rgba(255, 255, 255, .10);
            color: #fff;
            transform: translateX(2px);
        }

        .nav-link.is-active {
            background: linear-gradient(110deg, #f3d27e, var(--brand-gold));
            border-color: #f8df9c;
            color: #18243b;
            font-weight: 850;
            box-shadow: 0 5px 14px rgba(0, 0, 0, .18);
        }

        .nav-link small {
            display: block;
            margin-top: .2rem;
            color: #c4ccda;
            font-size: .73rem;
            font-weight: 500;
        }

        .nav-link.is-active small { color: #59451d; }

        .sidebar-empty {
            padding: .5rem .75rem;
            color: #aab6ca;
            font-size: .8rem;
        }

        /* Page content */
        .portal-content {
            min-width: 0;
            max-width: 1600px;
            width: 100%;
            margin: 0 auto;
            padding: 1.8rem 2rem 3rem;
        }

        .portal-page { display: none; }

        .portal-page.is-active {
            display: block;
            animation: pageReveal .24s ease both;
        }

        @keyframes pageReveal {
            from { opacity: 0; transform: translateY(7px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            margin-top: 0;
            padding: 1.8rem;
            overflow: hidden;
            border: 1px solid #e8edf4;
            border-radius: 17px;
            background: var(--brand-white);
            box-shadow: 0 8px 28px rgba(15, 23, 42, .055);
        }

        .card h2 {
            margin: 0 0 1.2rem;
            padding-bottom: .9rem;
            border-bottom: 1px solid var(--brand-border);
            color: var(--brand-navy);
            font-size: 1.35rem;
            font-weight: 850;
            letter-spacing: -.035em;
        }

        .card h3 {
            color: var(--brand-navy);
            font-size: 1.02rem;
            font-weight: 800;
        }

        .attendance-section-block {
            margin-top: 1.1rem;
            padding: 1.15rem;
            border: 1px solid var(--brand-border);
            border-radius: 13px;
            background: #f8fafc;
        }

        .attendance-section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin: 0 0 .8rem;
        }

        .attendance-section-heading h3 {
            margin: 0;
            font-size: 1rem;
        }

        .attendance-section-heading span {
            color: var(--brand-muted);
            font-size: .8rem;
            font-weight: 650;
        }

        dl {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        dl > div {
            padding: 1rem;
            border: 1px solid var(--brand-border);
            border-radius: 11px;
            background: #f8fafc;
        }

        dt {
            color: var(--brand-muted);
            font-size: .77rem;
            font-weight: 750;
            letter-spacing: .035em;
        }

        dd {
            margin: .3rem 0 0;
            color: var(--brand-navy);
            font-size: .96rem;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        button {
            border: 0;
            border-radius: 9px;
            padding: .62rem .95rem;
            background: var(--brand-navy);
            color: #fff;
            font-size: .82rem;
            font-weight: 750;
            cursor: pointer;
            transition: .2s ease;
        }

        button:hover {
            background: var(--brand-navy-light);
            box-shadow: 0 4px 12px rgba(20, 33, 61, .16);
        }

        input, select {
            max-width: 100%;
            min-height: 38px;
            padding: .52rem .65rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            color: var(--brand-text);
            font: inherit;
        }

        input:focus, select:focus {
            outline: 3px solid rgba(234, 191, 88, .25);
            border-color: var(--brand-gold-dark);
        }

        .entry {
            display: flex;
            align-items: center;
            gap: .65rem;
            flex-wrap: wrap;
            padding: .8rem 0;
            border-bottom: 1px solid var(--brand-border);
        }

        .muted {
            color: var(--brand-muted);
            font-size: .84rem;
        }

        .status {
            margin: 0 0 1rem;
            padding: .9rem 1rem;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            background: #f0fdf4;
            color: #166534;
            font-weight: 700;
        }

        .error {
            padding: .9rem 1rem;
            border: 1px solid #fecaca;
            border-radius: 10px;
            background: #fef2f2;
            color: var(--brand-red);
        }

        .saved-note {
            margin-top: .45rem;
            color: var(--brand-green);
            font-size: .8rem;
            font-weight: 750;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            color: var(--brand-text);
            font-size: .84rem;
            text-align: left;
        }

        thead th {
            background: #edf2f8;
            color: var(--brand-navy);
            font-size: .75rem;
            font-weight: 850;
            letter-spacing: .035em;
            text-transform: uppercase;
        }

        th, td {
            padding: .8rem .7rem;
            border-bottom: 1px solid var(--brand-border);
            vertical-align: middle;
        }

        tbody tr:hover { background: #f8fafc; }

        a { color: #24558c; font-weight: 650; }

        @media(max-width: 1050px) {
            .portal-layout { grid-template-columns: 235px minmax(0, 1fr); }
            .portal-content { padding: 1.3rem; }
            .portal-topbar { padding-inline: 1.25rem; }
        }

        @media(max-width: 820px) {
            .portal-layout { grid-template-columns: 1fr; }

            .sidebar {
                position: sticky;
                top: 76px;
                z-index: 25;
                width: 100%;
                height: auto;
                max-height: 160px;
                display: flex;
                align-items: center;
                gap: .3rem;
                overflow-x: auto;
                overflow-y: hidden;
                padding: .6rem .75rem;
                border-right: 0;
                border-bottom: 1px solid #263858;
            }

            .sidebar-label { display: none; }

            .nav-link {
                flex: 0 0 auto;
                margin: 0;
                padding: .65rem .8rem;
                white-space: nowrap;
            }

            .sidebar-empty { display: none; }
            .portal-content { padding: 1rem; }
        }

        @media(max-width: 600px) {
            .portal-topbar {
                min-height: 68px;
                padding: .6rem .75rem;
                gap: .5rem;
            }

            .portal-brand { gap: .55rem; }
            .portal-brand-mark {
                width: 39px;
                height: 39px;
                flex-basis: 39px;
                border-radius: 11px;
            }

            .portal-brand h1 { font-size: .9rem; }
            .portal-brand p { font-size: .59rem; }
            .profile-meta { display: none; }

            .teacher-profile {
                padding: .2rem;
                border: 0;
                background: transparent;
            }

            .profile-avatar {
                width: 35px;
                height: 35px;
                flex-basis: 35px;
            }

            .logout-button {
                min-height: 36px;
                padding: .48rem .65rem;
                font-size: .72rem;
            }

            .sidebar { top: 68px; }
            .portal-content { padding: .75rem; }
            .card { padding: 1rem; border-radius: 13px; }
            .card h2 { font-size: 1.15rem; }
            dl { grid-template-columns: 1fr; gap: .65rem; }
            th, td { padding: .6rem .5rem; }
        }

        @media(prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }
        }

        /* Teacher profile and account settings */
        .profile-avatar-image {
            width: 44px;
            height: 44px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid var(--brand-gold);
        }
        .profile-page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .profile-page-heading h2 { margin: .3rem 0; }
        .eyebrow {
            color: #a87920;
            font-size: .7rem;
            font-weight: 900;
            letter-spacing: .15em;
        }
        .account-status {
            display: inline-flex;
            align-items: center;
            padding: .5rem .8rem;
            border-radius: 999px;
            background: #e8f7ee;
            color: #17643b;
            font-size: .78rem;
            font-weight: 800;
        }
        .profile-layout {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.15rem;
        }
        .settings-card {
            min-width: 0;
            padding: 1.25rem;
            border: 1px solid var(--brand-border);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(20,33,61,.045);
        }
        .settings-card h3 {
            margin: 0 0 .4rem;
            color: var(--brand-navy);
            font-size: 1.05rem;
            font-weight: 850;
        }
        .settings-card > p { margin-top: 0; }
        .large-profile-photo {
            width: 126px;
            height: 126px;
            display: grid;
            place-items: center;
            overflow: hidden;
            margin: 1rem auto 1.25rem;
            border: 4px solid #f4e5bf;
            border-radius: 50%;
            background: linear-gradient(145deg, #14213d, #29466e);
            color: #fff;
            font-size: 2.8rem;
            font-weight: 900;
        }
        .large-profile-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .settings-form {
            display: grid;
            gap: .9rem;
            margin-top: 1rem;
        }
        .settings-field {
            display: grid;
            gap: .4rem;
        }
        .settings-form label {
            color: var(--brand-navy);
            font-size: .82rem;
            font-weight: 800;
        }
        .settings-form input {
            width: 100%;
            min-height: 43px;
            padding: .65rem .8rem;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #fbfdff;
            color: #17243b;
            font: inherit;
        }
        .settings-form input:focus {
            outline: 3px solid rgba(234,191,88,.24);
            border-color: #c49336;
        }
        .settings-form input[type="file"] {
            min-height: auto;
            padding: .55rem;
            font-size: .8rem;
        }
        .settings-form button,
        .settings-card > form button {
            min-height: 42px;
            padding: .65rem 1rem;
            border: 0;
            border-radius: 9px;
            background: var(--brand-navy);
            color: #fff;
            font-weight: 800;
            cursor: pointer;
        }
        .settings-form button:hover,
        .settings-card > form button:hover { filter: brightness(1.15); }
        .settings-card .danger-button {
            width: 100%;
            margin-top: .75rem;
            background: #fff1f2;
            color: #a51d32;
            border: 1px solid #fecdd3;
        }
        .account-details {
            display: grid;
            gap: 0;
            margin: 1rem 0;
        }
        .account-details > div {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: .8rem 0;
            border-bottom: 1px solid var(--brand-border);
        }
        .account-details dt { color: #64748b; font-size: .82rem; }
        .account-details dd {
            margin: 0;
            color: var(--brand-navy);
            font-size: .84rem;
            font-weight: 800;
            text-align: right;
            overflow-wrap: anywhere;
        }
        .settings-note {
            padding: .8rem;
            border-radius: 9px;
            background: #f1f5f9;
            color: #475569;
            font-size: .8rem;
        }
        .profile-error {
            margin-bottom: 1rem;
            padding: 1rem;
            border: 1px solid #fecaca;
            border-radius: 10px;
            background: #fff1f2;
            color: #991b1b;
        }
        .profile-error ul { margin: .5rem 0 0; padding-left: 1.25rem; }

        /* Readable, responsive tables across the teacher portal */
        .portal-content table {
            width: 100%;
            min-width: 700px;
            border-collapse: separate;
            border-spacing: 0;
            color: var(--brand-text);
            font-size: .84rem;
        }
        .portal-content table thead th {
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
        .portal-content table th,
        .portal-content table td {
            padding: .8rem;
            border-bottom: 1px solid var(--brand-border);
            vertical-align: middle;
        }
        .portal-content table tbody tr:nth-child(even) { background: #f8fafc; }
        .portal-content table tbody tr:hover { background: #fff8e8; }
        .portal-content table td { line-height: 1.5; }
        .portal-content table input[type="number"] {
            width: 105px;
            min-width: 90px;
            padding: .5rem;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }
        .portal-content [style*="overflow-x:auto"] {
            max-width: 100%;
            overflow-x: auto;
            border: 1px solid var(--brand-border);
            border-radius: 11px;
        }
        .portal-content table th:first-child,
        .portal-content table td:first-child { font-weight: 750; }

        @media (max-width: 760px) {
            .profile-layout { grid-template-columns: 1fr; }
            .profile-page-heading { flex-direction: column; }
            .account-details > div { flex-direction: column; gap: .25rem; }
            .account-details dd { text-align: left; }
        }

    </style>
</head>
<body>
<header class="portal-topbar">
    <div class="portal-brand">
        <span class="portal-brand-mark">MI</span>
        <div>
            <p>Madrasa Ifaa Islaamaa</p>
            <h1>Teacher Portal</h1>
        </div>
    </div>

    <div class="portal-top-actions">
        <div class="teacher-profile">
            @if ($teacher->photo_path)
                <img class="profile-avatar profile-avatar-image"
                     src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($teacher->photo_path) }}"
                     alt="Teacher profile photo">
            @else
                <span class="profile-avatar">{{ strtoupper(substr($teacher->user->name, 0, 1)) }}</span>
            @endif
            <div class="profile-meta">
                <span class="teacher-name">{{ $teacher->user->name }}</span>
                <span class="profile-role">Teacher account</span>
            </div>
        </div>

        <form method="post" action="{{ route('teacher.logout') }}">
            @csrf
            <button class="logout-button" type="submit">
                <span aria-hidden="true">↪</span>
                <span>Logout</span>
            </button>
        </form>
    </div>
</header>
<div class="portal-layout">
    <aside class="sidebar" aria-label="Teacher navigation">
        <div class="sidebar-label">Main menu</div>
                <a class="nav-link is-active" href="#" data-page-link="dashboard">Dashboard</a>
        <a class="nav-link" href="{{ route('school-profile.show') }}">
            School Profile
        </a>

        <a class="nav-link" href="#" data-page-link="my-profile">My Profile & Settings</a>
        <a class="nav-link" href="{{ route('hrm.payslips.index') }}">My Payslips</a>
        <a class="nav-link" href="{{ route('hrm.performance.my-reviews') }}">My Performance Reviews</a>
        <a class="nav-link" href="#" data-page-link="published-timetable">My Timetable</a>
        <a class="nav-link" href="#" data-page-link="attendance-register">Attendance register</a>
        <a class="nav-link" href="{{ route('attendance.reports.show', ['from' => now()->startOfMonth()->toDateString(), 'until' => today()->toDateString()]) }}">Attendance reports</a>

        <a class="nav-link" href="#" data-page-link="teaching-assignments">My teaching assignments</a>

        <div class="sidebar-label">Marks and assessments</div>
        @forelse ($teacher->assignments as $assignment)
            <a class="nav-link" href="#" data-page-link="assignment-{{ $assignment->id }}">
                {{ $assignment->section->grade->name }} · {{ $assignment->section->name }}
                <small>{{ $assignment->subject->name }}</small>
            </a>
        @empty
            <div class="sidebar-empty">No teaching assignments.</div>
        @endforelse

    </aside>
    <main class="portal-content">
    @if (session('status'))<p class="status">{{ session('status') }}</p>@endif

    <section class="card portal-page is-active" data-page="dashboard" id="dashboard-top">
        <h2>Teacher profile</h2>
        <dl>
            <div><dt>Email</dt><dd>{{ $teacher->user->email }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $teacher->phone ?: '—' }}</dd></div>
            <div><dt>Employment status</dt><dd>{{ ucfirst($teacher->employment_status) }}</dd></div>
            <div><dt>Date joined</dt><dd>{{ $teacher->joined_on?->format('M j, Y') ?: '—' }}</dd></div>
        </dl>
    </section>
    <section class="card portal-page" data-page="my-profile" id="my-profile">
        <div class="profile-page-heading">
            <div>
                <span class="eyebrow">ACCOUNT CENTRE</span>
                <h2>My Profile & Settings</h2>
                <p class="muted">Manage your personal information, profile photo and account security.</p>
            </div>
            <span class="account-status">● {{ ucfirst($teacher->employment_status) }}</span>
        </div>

        @if ($errors->any())
            <div class="profile-error" role="alert">
                <strong>Please check the information below:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="profile-layout">
            <section class="settings-card photo-settings">
                <h3>Profile photo</h3>
                <p class="muted">Use a clear photo so the school can identify your account.</p>

                <div class="large-profile-photo">
                    @if ($teacher->photo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($teacher->photo_path) }}"
                             alt="Your profile photo">
                    @else
                        <span>{{ strtoupper(substr($teacher->user->name, 0, 1)) }}</span>
                    @endif
                </div>

                <form method="post" action="{{ route('teacher.profile.photo.update') }}"
                      enctype="multipart/form-data" class="settings-form">
                    @csrf
                    <label for="teacher-photo">Choose a new photo</label>
                    <input id="teacher-photo" type="file" name="photo"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                    <small class="muted">JPG, PNG or WEBP · Maximum 3 MB</small>
                    <button type="submit">Upload profile photo</button>
                </form>

                @if ($teacher->photo_path)
                    <form method="post" action="{{ route('teacher.profile.photo.delete') }}"
                          onsubmit="return confirm('Are you sure you want to remove your profile photo?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="danger-button">Remove photo</button>
                    </form>
                @endif
            </section>

            <section class="settings-card">
                <h3>Personal information</h3>
                <p class="muted">Update the name and contact details linked to your teacher account.</p>

                <form method="post" action="{{ route('teacher.profile.update') }}" class="settings-form">
                    @csrf
                    @method('PUT')

                    <div class="settings-field">
                        <label for="teacher-name">Full name</label>
                        <input id="teacher-name" type="text" name="name"
                               value="{{ old('name', $teacher->user->name) }}"
                               maxlength="255" autocomplete="name" required>
                    </div>

                    <div class="settings-field">
                        <label for="teacher-email">Email address</label>
                        <input id="teacher-email" type="email" name="email"
                               value="{{ old('email', $teacher->user->email) }}"
                               maxlength="255" autocomplete="email" required>
                    </div>

                    <div class="settings-field">
                        <label for="teacher-phone">Phone number</label>
                        <input id="teacher-phone" type="tel" name="phone"
                               value="{{ old('phone', $teacher->phone) }}"
                               maxlength="40" autocomplete="tel">
                    </div>

                    <button type="submit">Save profile changes</button>
                </form>
            </section>

            <section class="settings-card password-settings">
                <h3>Change password</h3>
                <p class="muted">Choose a strong password that you do not use on other websites.</p>

                <form method="post" action="{{ route('teacher.profile.password.update') }}"
                      class="settings-form">
                    @csrf
                    @method('PUT')

                    <div class="settings-field">
                        <label for="current-password">Current password</label>
                        <input id="current-password" type="password" name="current_password"
                               autocomplete="current-password" required>
                    </div>

                    <div class="settings-field">
                        <label for="new-password">New password</label>
                        <input id="new-password" type="password" name="password"
                               minlength="8" autocomplete="new-password" required>
                        <small class="muted">At least 8 characters.</small>
                    </div>

                    <div class="settings-field">
                        <label for="confirm-password">Confirm new password</label>
                        <input id="confirm-password" type="password" name="password_confirmation"
                               minlength="8" autocomplete="new-password" required>
                    </div>

                    <button type="submit">Update password</button>
                </form>
            </section>

            <section class="settings-card account-settings">
                <h3>Account information</h3>
                <p class="muted">These details are managed by the school administration.</p>
                <dl class="account-details">
                    <div><dt>Employment status</dt><dd>{{ ucfirst($teacher->employment_status) }}</dd></div>
                    <div><dt>Date joined</dt><dd>{{ $teacher->joined_on?->format('M j, Y') ?: 'Not provided' }}</dd></div>
                    <div><dt>Account email</dt><dd>{{ $teacher->user->email }}</dd></div>
                    <div><dt>Account type</dt><dd>Teacher</dd></div>
                </dl>
                <p class="settings-note">If your employment status or joining date is incorrect, please contact the school administrator.</p>
            </section>
        </div>
    </section>

    <section class="card portal-page" data-page="teaching-assignments" id="teaching-assignments">
        <h2>My teaching assignments</h2>
        @if ($teacher->assignments->isEmpty())
            <p>No classes or subjects have been assigned yet. Please contact the school administrator.</p>
        @else
            <div style="overflow-x:auto"><table style="width:100%;text-align:left;border-collapse:collapse"><thead><tr><th>Academic year</th><th>Grade / section</th><th>Subject</th></tr></thead><tbody>
                @foreach ($teacher->assignments as $assignment)
                    <tr><td>{{ $assignment->section->academicYear->name }}</td><td>{{ $assignment->section->grade->name }} · {{ $assignment->section->name }}</td><td>{{ $assignment->subject->name }}</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
    <section class="card portal-page" data-page="published-timetable" id="published-timetable">
        <h2>My published timetable</h2>
        <p class="muted">Only lessons assigned to you and published by the school administrator are displayed here.</p>

        @forelse ($publishedTimetables as $timetable)
            <div style="margin-top:1.25rem;padding:1rem;border:1px solid #e7e5e4;border-radius:.7rem">
                <h3 style="margin:.1rem 0 .5rem">
                    {{ $timetable->academicYear?->name ?? 'Academic year' }}
                    · {{ $timetable->term?->name ?? 'Term' }}
                </h3>
                <p class="muted">
                    {{ $timetable->section?->grade?->name ?? 'Grade' }}
                    · {{ $timetable->section?->name ?? 'Section' }}
                </p>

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
                                                @if ($entry->room)
                                                    <br><span class="muted">Room: {{ $entry->room }}</span>
                                                @endif
                                            @else
                                                <span class="muted">—</span>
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
            <p class="muted">No published timetable has been assigned to you yet.</p>
        @endforelse
    </section>

    <section class="card portal-page" data-page="attendance-register" id="attendance-register">
        <h2>Attendance register</h2>
        <p class="muted">One register for all your assigned sections. Ended sessions remain visible as read-only attendance reports.</p>
        <div style="margin-bottom:1rem"><a href="{{ route('attendance.reports.show', ['from' => now()->startOfMonth()->toDateString(), 'until' => today()->toDateString()]) }}">Open monthly attendance report and downloads</a></div>
        @if ($attendanceSessions->isEmpty())
            <p class="muted">No attendance sessions have been created for your assigned classes this month.</p>
        @elseif ($attendanceRowCount === 0)
            <p class="muted">There are no students assigned to the sessions yet.</p>
        @else
            @foreach ($attendanceSessions->groupBy('section_id') as $sectionSessions)
                @php
                    $section = $sectionSessions->first()->section;
                @endphp
                <div class="attendance-section-block">
                    <div class="attendance-section-heading">
                        <h3>{{ $section->grade->name }} · {{ $section->name }}</h3>
                        <span>{{ $sectionSessions->count() }} attendance {{ \Illuminate\Support\Str::plural('session', $sectionSessions->count()) }}</span>
                    </div>
                    <div style="overflow-x:auto"><table><thead><tr><th>Date / session report</th><th>Student</th><th>Attendance</th><th>Recorded by</th><th>Session</th><th>Action</th></tr></thead><tbody>
                        @foreach ($sectionSessions as $attendanceSession)
                            @php
                                $sessionSummary = $attendanceSession->attendanceReportSummary();
                            @endphp
                            @foreach ($attendanceSession->section->students->sortBy('full_name') as $student)
                                @php
                                    $attendanceRecord = $attendanceSession->records->firstWhere('student_id', $student->id);
                                    $savedStatus = $attendanceRecord?->status ?? '';
                                    $attendanceFormId = 'attendance-'.$attendanceSession->id.'-'.$student->id;
                                @endphp
                                <tr id="{{ $attendanceFormId }}-row">
                                    <td>@if($loop->first)<span id="attendance-session-{{ $attendanceSession->id }}"></span>@endif<form id="{{ $attendanceFormId }}" method="post" action="{{ route('teacher.attendance.store') }}">@csrf<input type="hidden" name="attendance_session_id" value="{{ $attendanceSession->id }}"><input type="hidden" name="student_id" value="{{ $student->id }}"></form>{{ $attendanceSession->session_date->format('M j, Y') }} · {{ $attendanceSession->name }}<br><span class="muted">Window: {{ $attendanceSession->starts_at?->format('M j, H:i') ?? '—' }} – {{ $attendanceSession->ends_at?->format('M j, H:i') ?? '—' }}</span><br><span class="muted">{{ $sessionSummary['marked'] }}/{{ $sessionSummary['total'] }} marked · P {{ $sessionSummary['counts']['present'] }} · A {{ $sessionSummary['counts']['absent'] }} · L {{ $sessionSummary['counts']['late'] }} · E {{ $sessionSummary['counts']['excused'] }} · {{ $sessionSummary['completion'] }}%</span></td>
                                    <td>{{ $student->full_name }}<br><span class="muted">{{ $student->admission_number }}</span></td>
                                    <td>@if($attendanceSession->isEditableByTeacher())<select form="{{ $attendanceFormId }}" name="status" required aria-label="Attendance for {{ $student->full_name }}"><option value="" disabled @selected($savedStatus === '')>Select status</option><option value="present" @selected($savedStatus === 'present')>Present</option><option value="absent" @selected($savedStatus === 'absent')>Absent</option><option value="late" @selected($savedStatus === 'late')>Late</option><option value="excused" @selected($savedStatus === 'excused')>Excused</option></select>@else{{ $savedStatus ? ucfirst(str_replace('_',' ',$savedStatus)) : 'Not recorded' }}@endif</td>
                                    <td>{{ $attendanceRecord?->recorder?->name ?? '—' }}@if($attendanceRecord)<br><span class="muted">{{ $attendanceRecord->updated_at->format('M j, H:i') }}</span>@endif</td>
                                    <td>{{ $attendanceSession->status === 'completed' ? 'Completed' : ($attendanceSession->isEditableByTeacher() ? 'Open' : 'Ended · read only') }}</td>
                                    <td>@if($attendanceSession->isEditableByTeacher())<button form="{{ $attendanceFormId }}" type="submit">Save</button>@else<span class="muted">Locked</span>@endif
                                        @if(session('attendance_saved_'.$attendanceSession->id.'_'.$student->id))<div class="saved-note" role="status">{{ session('attendance_saved_'.$attendanceSession->id.'_'.$student->id) }}</div>@endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody></table></div>
                </div>
            @endforeach
        @endif
    </section>
    @foreach ($teacher->assignments as $assignment)
        <section class="card portal-page" data-page="assignment-{{ $assignment->id }}" id="assignment-{{ $assignment->id }}">
            <h2>Marks · {{ $assignment->section->grade->name }} {{ $assignment->section->name }} · {{ $assignment->term?->name ?? 'Semester not assigned' }} · {{ $assignment->subject->name }}</h2>
            @php
                $examSubjects = $assignment->section->exams
                    ->filter(fn ($exam) => ! $assignment->term_id || (int) $assignment->term_id === (int) $exam->term_id)
                    ->flatMap(fn ($exam) => $exam->subjects->where('subject_id', $assignment->subject_id));
            @endphp
            @forelse ($examSubjects as $examSubject)
                @php
                    $components = $examSubject->components;
                    $termIsOpen = $termEntryOpen[$examSubject->id] ?? true;
                    $teacherCanEditMarks = $termIsOpen && in_array($examSubject->marks_status, ['draft', 'returned'], true) && ! in_array($examSubject->exam->status, ['completed', 'published'], true);
                    $registerStatus = ['draft' => 'Draft', 'submitted' => 'Waiting for Admin review', 'returned' => 'Returned for correction', 'approved' => 'Approved'];
                @endphp
                <div style="border-top:1px solid #e7e5e4;margin-top:1rem;padding-top:1rem">
                    <h3>{{ $examSubject->exam->name }} · {{ $examSubject->exam->term?->name ?? 'No semester' }} · {{ $examSubject->subject->name }}</h3>
                    <p class="muted">Register status: <strong>{{ $registerStatus[$examSubject->marks_status] ?? ucfirst($examSubject->marks_status) }}</strong></p>
                    @if($examSubject->marks_status === 'returned' && $examSubject->review_note)<p class="error">Admin feedback: {{ $examSubject->review_note }}</p>@endif
                    @if(! $termIsOpen)<p class="muted">This semester is locked until every teacher has submitted the previous semester registers.</p>@endif
                    @if ($teacherCanEditMarks)
                        <form method="post" action="{{ route('teacher.assessment-components.save', $examSubject) }}" data-assessment-editor>
                            @csrf
                            <div data-component-rows>
                                @foreach ($components as $index => $component)
                                    <div class="entry component-row">
                                        <input type="hidden" name="components[{{ $index }}][id]" value="{{ $component->id }}">
                                        <label>Assessment <input type="text" name="components[{{ $index }}][name]" value="{{ $component->name }}" maxlength="80" required></label>
                                        <label>Weight % <input type="number" name="components[{{ $index }}][weight]" value="{{ $component->weight }}" min="0.01" max="100" step="0.01" required></label>
                                        <label>Maximum mark <input type="number" name="components[{{ $index }}][max_marks]" value="{{ $component->max_marks }}" min="0.01" step="0.01" required></label>
                                        <button type="button" data-remove-component>Remove</button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" data-add-component>Add assessment type</button>
                            <button type="submit">Save types and weights</button>
                            <span class="muted">Weights must total 100%. Score contribution = mark ÷ maximum mark × weight. A type with saved marks cannot be removed or lowered below a saved mark.</span>
                        </form>
                    @endif

                    @if ($components->isEmpty())
                        <p class="muted">Add assessment types and save their weights before entering marks.</p>
                    @else
                        <div style="overflow-x:auto;margin-top:1rem">
                            <table>
                                <thead><tr><th>Student</th>@foreach ($components as $component)<th>{{ $component->name }}<br><span class="muted">{{ $component->weight }}% · max {{ $component->max_marks }}</span></th>@endforeach<th>Current total</th>@if($teacherCanEditMarks)<th>Save</th>@endif</tr></thead>
                                <tbody>
                                @foreach ($assignment->section->students->sortBy('full_name') as $student)
                                    @php
                                        $markFormId = 'marks-'.$examSubject->id.'-'.$student->id;
                                    @endphp
                                    @php
                                        $studentWeightedTotal = 0;
                                        $studentCompletedComponents = 0;
                                        foreach ($components as $component) {
                                            $componentMark = $component->marks->firstWhere('student_id', $student->id);
                                            if ($componentMark && (float) $component->max_marks > 0) {
                                                $studentWeightedTotal += ((float) $componentMark->marks_obtained / (float) $component->max_marks) * (float) $component->weight;
                                                $studentCompletedComponents++;
                                            }
                                        }
                                    @endphp
                                    <tr id="{{ $markFormId }}-row">
                                        <td>{{ $student->full_name }}<br><span class="muted">{{ $student->admission_number }}</span><form id="{{ $markFormId }}" method="post" action="{{ route('teacher.marks.store') }}">@csrf<input type="hidden" name="exam_subject_id" value="{{ $examSubject->id }}"><input type="hidden" name="student_id" value="{{ $student->id }}"></form></td>
                                        @foreach ($components as $component)
                                            @php
                                                $existingMark = $component->marks->firstWhere('student_id', $student->id);
                                            @endphp
                                            <td>@if($teacherCanEditMarks)<input form="{{ $markFormId }}" type="number" name="marks[{{ $component->id }}]" min="0" max="{{ $component->max_marks }}" step="0.01" value="{{ $existingMark?->marks_obtained }}" aria-label="{{ $component->name }} for {{ $student->full_name }}">@else{{ $existingMark?->marks_obtained ?? '—' }}@endif</td>
                                        @endforeach
                                        <td>{{ $studentCompletedComponents }}/{{ $components->count() }} · {{ number_format($studentWeightedTotal, 2) }}%</td>
                                        @if($teacherCanEditMarks)<td><button form="{{ $markFormId }}" type="submit">Save draft</button>
                                            @if(session('marks_saved_'.$examSubject->id.'_'.$student->id))<div class="saved-note" role="status">{{ session('marks_saved_'.$examSubject->id.'_'.$student->id) }}</div>@endif
                                        </td>@endif
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($teacherCanEditMarks)
                            <form method="post" action="{{ route('teacher.assessment-marks.submit', $examSubject) }}" style="margin-top:1rem">@csrf<button type="submit">Submit completed register to Admin</button></form>
                            @if($errors->has('marks_register_'.$examSubject->id))<p id="marks-register-error-{{ $examSubject->id }}" class="error" role="alert">{{ $errors->first('marks_register_'.$examSubject->id) }}</p>@endif
                        @endif
                        @if($examSubject->marks_status === 'submitted')<p class="muted">The register is locked until Admin approves it or returns it for correction.</p>@endif
                    @endif
                </div>
            @empty
                <p class="muted">No exam subject has been scheduled for this assignment yet.</p>
            @endforelse
        </section>
    @endforeach
</main>
</div>
<script>
(() => {
    const links = document.querySelectorAll('[data-page-link]');
    const pages = Array.from(document.querySelectorAll('[data-page]'));

    function showPage(name, updateUrl = true) {
        const target = pages.find(page => page.dataset.page === name);
        if (!target) return;

        pages.forEach(page => {
            page.classList.toggle('is-active', page === target);
        });

        links.forEach(link => {
            const active = link.dataset.pageLink === name;
            link.classList.toggle('is-active', active);
            if (active) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        if (updateUrl) {
            history.replaceState(null, '', '#' + encodeURIComponent(name));
        }
    }

    links.forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            showPage(link.dataset.pageLink);
        });
    });

    const requestedPage = decodeURIComponent(window.location.hash.slice(1));
    showPage(pages.some(page => page.dataset.page === requestedPage)
        ? requestedPage
        : 'dashboard', false);
})();

document.querySelectorAll('[data-assessment-editor]').forEach((editor) => {
    const rows = editor.querySelector('[data-component-rows]');
    let nextIndex = rows.querySelectorAll('.component-row').length;
    editor.querySelector('[data-add-component]').addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'entry component-row';
        const fields = [
            ['Assessment', 'name', 'text', '', ''],
            ['Weight %', 'weight', 'number', '0.01', '100'],
            ['Maximum mark', 'max_marks', 'number', '0.01', '999999.99'],
        ];
        fields.forEach(([label, field, type, min, max]) => {
            const wrapper = document.createElement('label');
            wrapper.textContent = label + ' ';
            const input = document.createElement('input');
            input.type = type;
            input.name = `components[${nextIndex}][${field}]`;
            input.required = true;
            if (type === 'number') {
                input.min = min;
                input.max = max;
                input.step = '0.01';
                if (field === 'max_marks') input.value = '100';
            } else {
                input.maxLength = 80;
            }
            wrapper.append(input);
            row.append(wrapper);
        });
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.textContent = 'Remove';
        remove.addEventListener('click', () => row.remove());
        row.append(remove);
        rows.append(row);
        nextIndex += 1;
    });
    editor.querySelectorAll('[data-remove-component]').forEach((button) => {
        button.addEventListener('click', () => button.closest('.component-row').remove());
    });
});
</script>
</body>
</html>

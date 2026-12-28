@php
    $logo = $school->logo_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo_path)
        : asset('images/logo.jpg');

    $primary = $school->primary_color ?: '#172b4d';
    $secondary = $school->secondary_color ?: '#d4af37';

    $publicSections = [
        'About Our School' => [
            'About the School' => $school->about_school,
            'School History' => $school->school_history,
            'Established On' => $school->established_on?->format('F d, Y'),
        ],
        'Mission, Vision & Core Values' => [
            'Our Mission' => $school->mission,
            'Our Vision' => $school->vision,
            'Core Values' => $school->core_values,
        ],
    ];

    $addressParts = array_filter([
        $school->street,
        $school->kebele,
        $school->woreda,
        $school->zone,
        $school->region,
        $school->country,
    ]);

    $socialLinks = [
        'Website' => $school->website,
        'Facebook' => $school->facebook_url,
        'Telegram' => $school->telegram_url,
        'Instagram' => $school->instagram_url,
    ];

    $privateSections = [
        'School Leadership' => [
            'Principal / Director' => $school->principal_name,
            'Official Title' => $school->principal_title,
            'Principal Email' => $school->principal_email,
            'Principal Phone' => $school->principal_phone,
        ],
        'Legal & Registration' => [
            'Registration Number' => $school->registration_number,
            'School License Number' => $school->license_number,
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School Profile - {{ $school->name ?: 'Madrasaa Ifaa Islaamaa' }}</title>

    <style>
        :root {
            --school-primary: {{ $primary }};
            --school-secondary: {{ $secondary }};
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 28px 16px;
            background: #f3f5f9;
            color: #263247;
            font-family: Arial, Helvetica, sans-serif;
        }

        .profile-container {
            width: 100%;
            max-width: 1150px;
            margin: 0 auto;
        }

        .profile-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 17px;
            border-radius: 10px;
            background: var(--school-primary);
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .profile-card {
            overflow: hidden;
            margin-bottom: 25px;
            border: 1px solid #e1e6ee;
            border-radius: 20px;
            background: white;
            box-shadow: 0 6px 22px rgba(23,43,77,.06);
        }

        .profile-accent {
            height: 7px;
            background: linear-gradient(90deg, var(--school-primary), var(--school-secondary));
        }

        .identity {
            display: flex;
            align-items: center;
            gap: 25px;
            padding: 32px;
        }

        .school-logo {
            width: 112px;
            height: 112px;
            flex-shrink: 0;
            padding: 8px;
            border: 1px solid #e5e7eb;
            border-radius: 18px;
            object-fit: contain;
            background: #fff;
        }

        .eyebrow {
            margin: 0 0 8px;
            color: var(--school-secondary);
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            color: var(--school-primary);
            font-size: clamp(25px, 4vw, 36px);
            font-weight: 900;
            line-height: 1.25;
        }

        .motto {
            margin: 10px 0 0;
            color: #596579;
            font-size: 17px;
            font-style: italic;
            line-height: 1.7;
        }

        .badges {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 15px;
        }

        .badge {
            padding: 7px 13px;
            border: 1px solid var(--school-secondary);
            border-radius: 30px;
            color: var(--school-primary);
            font-size: 12px;
            font-weight: 800;
        }

        .badge.primary {
            border-color: var(--school-primary);
            background: var(--school-primary);
            color: white;
        }

        .section-heading {
            margin: 35px 0 17px;
            padding-bottom: 13px;
            border-bottom: 2px solid #e5e9f0;
        }

        .section-heading h2 {
            margin: 0;
            color: var(--school-primary);
            font-size: 23px;
            font-weight: 900;
        }

        .section-heading p {
            margin: 7px 0 0;
            color: #718096;
            font-size: 14px;
            line-height: 1.6;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .info-card {
            padding: 24px;
            border: 1px solid #e3e8ef;
            border-radius: 16px;
            background: white;
            box-shadow: 0 4px 14px rgba(23,43,77,.04);
        }

        .info-card h3 {
            margin: 0 0 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #edf0f4;
            color: var(--school-primary);
            font-size: 18px;
            font-weight: 900;
        }

        .info-item { margin-bottom: 19px; }
        .info-item:last-child { margin-bottom: 0; }

        .info-label {
            margin: 0 0 7px;
            color: #778196;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .info-value {
            margin: 0;
            color: #29364a;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.85;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }

        .info-value a {
            color: var(--school-primary);
            text-decoration: none;
        }

        .info-value a:hover { text-decoration: underline; }

        .color-row {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
        }

        .color-item {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 14px;
            font-weight: 700;
        }

        .color-swatch {
            width: 38px;
            height: 38px;
            border: 1px solid #d5d9df;
            border-radius: 10px;
        }

        .private-card {
            border-color: #f1d49a;
            background: #fffdf8;
        }

        .private-card h3 { color: #8a5a12; }

        .profile-footer {
            margin-top: 30px;
            padding: 20px;
            border-radius: 14px;
            background: #e9edf4;
            color: #657187;
            font-size: 13px;
            line-height: 1.7;
            text-align: center;
        }

        @media (max-width: 650px) {
            body { padding: 15px 10px; }
            .identity { flex-direction: column; align-items: flex-start; padding: 23px; }
            .school-logo { width: 90px; height: 90px; }
            .profile-grid { grid-template-columns: 1fr; }
            .info-card { padding: 19px; }
            .profile-topbar { align-items: flex-start; }
        }
    </style>
</head>

<body>
<div class="profile-container">

    <div class="profile-topbar">
        <a class="back-link" href="{{ route($dashboardRoute) }}">
            ← Back to Dashboard
        </a>
    </div>

    <header class="profile-card">
        <div class="profile-accent"></div>

        <div class="identity">
            <img src="{{ $logo }}" alt="School Logo" class="school-logo">

            <div>
                <p class="eyebrow">Official Institution Profile</p>

                <h1>{{ $school->name ?: 'Madrasaa Ifaa Islaamaa' }}</h1>

                @if ($school->motto)
                    <p class="motto">"{{ $school->motto }}"</p>
                @endif

                <div class="badges">
                    @if ($school->short_name)
                        <span class="badge primary">{{ $school->short_name }}</span>
                    @endif

                    @if ($school->school_code)
                        <span class="badge">School Code: {{ $school->school_code }}</span>
                    @endif
                </div>
            </div>
        </div>
    </header>

    <section>
        <div class="section-heading">
            <h2>Public School Information</h2>
            <p>Institutional identity and official public information.</p>
        </div>

        <div class="profile-grid">
            @foreach ($publicSections as $title => $items)
                @if (collect($items)->contains(fn ($value) => filled($value)))
                    <article class="info-card">
                        <h3>{{ $title }}</h3>

                        @foreach ($items as $label => $value)
                            @if (filled($value))
                                <div class="info-item">
                                    <p class="info-label">{{ $label }}</p>
                                    <p class="info-value">{{ $value }}</p>
                                </div>
                            @endif
                        @endforeach
                    </article>
                @endif
            @endforeach

            <article class="info-card">
                <h3>Contact Information</h3>

                @if ($school->contact_email)
                    <div class="info-item">
                        <p class="info-label">Official Email</p>
                        <p class="info-value">
                            <a href="mailto:{{ $school->contact_email }}">{{ $school->contact_email }}</a>
                        </p>
                    </div>
                @endif

                @if ($school->phone)
                    <div class="info-item">
                        <p class="info-label">Main Phone</p>
                        <p class="info-value">
                            <a href="tel:{{ $school->phone }}">{{ $school->phone }}</a>
                        </p>
                    </div>
                @endif

                @foreach ($socialLinks as $label => $url)
                    @if ($url)
                        <div class="info-item">
                            <p class="info-label">{{ $label }}</p>
                            <p class="info-value">
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $url }}</a>
                            </p>
                        </div>
                    @endif
                @endforeach
            </article>

            <article class="info-card">
                <h3>School Address</h3>

                @if (count($addressParts))
                    <p class="info-value">{{ implode(', ', $addressParts) }}</p>
                @endif

                @if ($school->address)
                    <p class="info-value" style="margin-top:12px">{{ $school->address }}</p>
                @endif
            </article>

            <article class="info-card">
                <h3>School Branding</h3>

                <div class="color-row">
                    <div>
                        <p class="info-label">Primary Color</p>
                        <div class="color-item">
                            <span class="color-swatch" style="background:{{ $primary }}"></span>
                            {{ $primary }}
                        </div>
                    </div>

                    <div>
                        <p class="info-label">Secondary Color</p>
                        <div class="color-item">
                            <span class="color-swatch" style="background:{{ $secondary }}"></span>
                            {{ $secondary }}
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </section>

    @if ($canViewPrivate)
        <section>
            <div class="section-heading">
                <h2>Private & Administrative Information</h2>
                <p>Restricted institutional leadership and legal information.</p>
            </div>

            <div class="profile-grid">
                @foreach ($privateSections as $title => $items)
                    @if (collect($items)->contains(fn ($value) => filled($value)))
                        <article class="info-card private-card">
                            <h3>{{ $title }}</h3>

                            @foreach ($items as $label => $value)
                                @if (filled($value))
                                    <div class="info-item">
                                        <p class="info-label">{{ $label }}</p>
                                        <p class="info-value">{{ $value }}</p>
                                    </div>
                                @endif
                            @endforeach
                        </article>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    <footer class="profile-footer">
        {{ $school->name ?: 'Madrasaa Ifaa Islaamaa' }}<br>
        Official School Profile
    </footer>

</div>
</body>
</html>

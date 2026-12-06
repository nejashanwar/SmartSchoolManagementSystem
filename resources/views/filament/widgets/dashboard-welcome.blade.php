<section class="school-dashboard-welcome">
    <div class="school-dashboard-welcome__content">
        <div class="school-dashboard-welcome__eyebrow">
            MADRASA IFAA ISLAAMAA
        </div>

        <h1>Welcome back, {{ auth()->user()?->name ?? 'Administrator' }}</h1>

        <p class="school-dashboard-welcome__subtitle">
            Your school at a glance. Manage learning, people and daily activities from one place.
        </p>

        <div class="school-dashboard-welcome__date">
            <span>{{ now()->format('l, d F Y') }}</span>
            <span class="school-dashboard-welcome__dot"></span>
            <span>{{ now()->format('h:i A') }}</span>
        </div>
    </div>

    <div class="school-dashboard-welcome__identity">
        <div class="school-dashboard-welcome__logo">
            <img src="{{ asset('images/logo.jpg') }}" alt="Madrasa Ifaa Islaamaa">
        </div>
        <span class="school-dashboard-welcome__identity-label">SCHOOL MANAGEMENT</span>
    </div>

    <div class="school-dashboard-welcome__ornament school-dashboard-welcome__ornament--one"></div>
    <div class="school-dashboard-welcome__ornament school-dashboard-welcome__ornament--two"></div>
</section>

<x-filament-panels::page>
    @php
        $school = \App\Models\SchoolSetting::current();

        $logo = $school->logo_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo_path)
            : asset('images/logo.jpg');

        $primary = $school->primary_color ?: '#172b4d';
        $secondary = $school->secondary_color ?: '#d4af37';

        $canViewPrivate = auth()->user()?->hasAnyRole(['super_admin', 'ADMIN']) ?? false;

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

    <style>
    .school-profile-page {
        --profile-primary: {{ $primary }};
        --profile-secondary: {{ $secondary }};
        --profile-radius: 1.15rem;
        animation: profilePageEnter .65s ease-out both;
    }

    @keyframes profilePageEnter {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes profileCardEnter {
        from { opacity: 0; transform: translateY(18px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .school-profile-page > section:first-child {
        border-radius: 1.4rem;
        box-shadow: 0 8px 28px rgba(23, 43, 77, .09);
        transition: box-shadow .3s ease, transform .3s ease;
    }

    .school-profile-page > section:first-child:hover {
        box-shadow: 0 14px 36px rgba(23, 43, 77, .15);
        transform: translateY(-3px);
    }

    .school-profile-page > section:first-child img {
        transition: transform .4s ease;
    }

    .school-profile-page > section:first-child img:hover {
        transform: scale(1.06) rotate(-2deg);
    }

    .school-profile-page article {
        position: relative;
        overflow: hidden;
        border-radius: var(--profile-radius);
        box-shadow: 0 4px 15px rgba(23, 43, 77, .055);
        transition:
            transform .28s ease,
            box-shadow .28s ease,
            border-color .28s ease;
        animation: profileCardEnter .55s ease-out both;
    }

    .school-profile-page article:hover {
        transform: translateY(-5px);
        box-shadow: 0 13px 28px rgba(23, 43, 77, .12);
        border-color: var(--profile-secondary);
    }

    .school-profile-page article h3 {
        font-size: 1.08rem;
        font-weight: 800;
        letter-spacing: -.015em;
        line-height: 1.5;
        padding-bottom: .85rem;
        border-bottom-width: 2px;
        border-bottom-color: color-mix(in srgb, var(--profile-secondary) 45%, transparent);
    }

    .school-profile-page article p {
        line-height: 1.8;
    }

    .school-profile-page article p.text-xs {
        font-size: .72rem;
        letter-spacing: .075em;
        font-weight: 800;
    }

    .school-profile-page article p.text-sm {
        font-size: .94rem;
    }

    .school-profile-page > section > div:first-child h2 {
        font-size: 1.35rem;
        font-weight: 850;
        letter-spacing: -.025em;
    }

    .school-profile-page a {
        transition: color .2s ease, opacity .2s ease;
    }

    .school-profile-page a:hover {
        opacity: .78;
    }

    .school-profile-page footer {
        border-radius: 1rem;
        background: linear-gradient(
            110deg,
            color-mix(in srgb, var(--profile-primary) 7%, white),
            color-mix(in srgb, var(--profile-secondary) 12%, white)
        );
    }

    .school-profile-page .fi-btn {
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .school-profile-page .fi-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(23, 43, 77, .18);
    }

    @media (max-width: 640px) {
        .school-profile-page article {
            padding: 1.15rem;
        }

        .school-profile-page > section > div:first-child h2 {
            font-size: 1.15rem;
        }

        .school-profile-page article p.text-sm {
            font-size: .9rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .school-profile-page,
        .school-profile-page article {
            animation: none !important;
            transition: none !important;
        }

        .school-profile-page article:hover,
        .school-profile-page > section:first-child:hover {
            transform: none;
        }
    }

    /* SCHOOL PROFILE TYPOGRAPHY HIERARCHY */

    .school-profile-page > section:first-child h1 {
        font-size: clamp(2rem, 3.5vw, 2.8rem);
        font-weight: 900;
        line-height: 1.2;
        letter-spacing: -.035em;
        color: var(--profile-primary);
    }

    .school-profile-page > section:first-child p:first-child {
        font-size: .85rem;
        font-weight: 900;
        letter-spacing: .2em;
    }

    .school-profile-page > section:first-child p.italic {
        font-size: 1.15rem;
        line-height: 1.7;
        font-weight: 600;
    }

    .school-profile-page > section > div:first-child h2 {
        font-size: clamp(1.45rem, 2.5vw, 1.8rem);
        font-weight: 900;
        line-height: 1.35;
        color: var(--profile-primary);
    }

    .school-profile-page > section > div:first-child p {
        font-size: 1rem;
        line-height: 1.7;
        font-weight: 500;
    }

    .school-profile-page article h3 {
        font-size: 1.2rem;
        font-weight: 900;
        line-height: 1.5;
        letter-spacing: -.02em;
    }

    .school-profile-page article p.text-xs {
        font-size: .8rem;
        font-weight: 900;
        letter-spacing: .09em;
    }

    .school-profile-page article p.text-sm {
        font-size: 1.05rem;
        line-height: 1.85;
        font-weight: 600;
    }

    @media (max-width: 640px) {
        .school-profile-page > section:first-child h1 {
            font-size: 1.8rem;
        }

        .school-profile-page > section > div:first-child h2 {
            font-size: 1.35rem;
        }

        .school-profile-page article h3 {
            font-size: 1.1rem;
        }

        .school-profile-page article p.text-sm {
            font-size: .98rem;
        }
    }

</style>

<div class="school-profile-page space-y-8">

        {{-- SCHOOL IDENTITY HEADER --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="h-2" style="background: linear-gradient(90deg, {{ $primary }}, {{ $secondary }});"></div>

            <div class="flex flex-col gap-5 p-6 sm:flex-row sm:items-center sm:p-8">
                <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl border border-gray-200 bg-gray-50 p-2 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <img src="{{ $logo }}" alt="School Logo" class="h-full w-full object-contain">
                </div>

                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold uppercase tracking-[0.22em]" style="color: {{ $secondary }};">
                        Official Institution Profile
                    </p>

                    <h1 class="mt-2 text-2xl font-extrabold leading-tight tracking-tight text-gray-950 dark:text-white sm:text-3xl">
                        {{ $school->name ?: 'Madrasaa Ifaa Islaamaa' }}
                    </h1>

                    @if ($school->motto)
                        <p class="mt-2 text-base font-medium italic text-gray-600 dark:text-gray-300">
                            "{{ $school->motto }}"
                        </p>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($school->short_name)
                            <span class="rounded-full px-3 py-1 text-xs font-semibold text-white" style="background-color: {{ $primary }};">
                                {{ $school->short_name }}
                            </span>
                        @endif

                        @if ($school->school_code)
                            <span class="rounded-full border px-3 py-1 text-xs font-semibold" style="border-color: {{ $secondary }}; color: {{ $primary }};">
                                School Code: {{ $school->school_code }}
                            </span>
                        @endif
                    </div>
                </div>

                @if ($this->canEdit())
                    <div class="shrink-0">
                        <x-filament::button
                            wire:click="startEditing"
                            icon="heroicon-o-pencil-square"
                            size="lg"
                        >
                            Edit School Profile
                        </x-filament::button>
                    </div>
                @endif
            </div>
        </section>

        {{-- EDIT FORM --}}
        @if ($isEditing && $this->canEdit())
            <form wire:submit="save" class="space-y-5">
                <section class="rounded-2xl border-2 bg-white p-5 shadow-sm dark:bg-gray-900 sm:p-7"
                    style="border-color: {{ $secondary }};">
                    <div class="mb-6">
                        <p class="text-xs font-bold uppercase tracking-widest" style="color: {{ $secondary }};">
                            Profile Configuration
                        </p>
                        <h2 class="mt-1 text-xl font-bold text-gray-950 dark:text-white">
                            Edit School Information
                        </h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Complete the tabs and save your institutional information.
                        </p>
                    </div>

                    {{ $this->form }}
                </section>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-filament::button
                        type="button"
                        color="gray"
                        icon="heroicon-o-x-mark"
                        wire:click="cancelEditing"
                    >
                        Cancel
                    </x-filament::button>

                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-check-circle"
                        size="lg"
                    >
                        Save School Profile
                    </x-filament::button>
                </div>
            </form>
        @endif

        {{-- PUBLIC INFORMATION --}}
        <section class="space-y-5">
            <div class="flex items-center gap-3 border-b border-gray-200 pb-3 dark:border-gray-700">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl text-white" style="background-color: {{ $primary }};">
                    <x-filament::icon icon="heroicon-o-globe-alt" class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-gray-950 dark:text-white">
                        Public School Information
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Institutional identity and official public information.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                @foreach ($publicSections as $title => $items)
                    @php $hasItems = collect($items)->contains(fn ($value) => filled($value)); @endphp

                    @if ($hasItems)
                        <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <h3 class="mb-5 border-b pb-3 text-lg font-bold dark:border-gray-700" style="color: {{ $primary }};">
                                {{ $title }}
                            </h3>

                            <div class="space-y-5">
                                @foreach ($items as $label => $value)
                                    @if (filled($value))
                                        <div>
                                            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                                {{ $label }}
                                            </p>
                                            <p class="mt-2 whitespace-pre-line text-sm font-medium leading-7 text-gray-800 dark:text-gray-200">
                                                {{ $value }}
                                            </p>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </article>
                    @endif
                @endforeach

                {{-- PUBLIC CONTACT --}}
                <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="mb-5 border-b pb-3 text-lg font-bold dark:border-gray-700" style="color: {{ $primary }};">
                        Contact Information
                    </h3>

                    <div class="space-y-5">
                        @if ($school->contact_email)
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Official Email</p>
                                <a href="mailto:{{ $school->contact_email }}" class="mt-2 block break-all text-sm font-semibold text-primary-600 hover:underline">
                                    {{ $school->contact_email }}
                                </a>
                            </div>
                        @endif

                        @if ($school->phone)
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Main Phone</p>
                                <a href="tel:{{ $school->phone }}" class="mt-2 block text-sm font-semibold text-primary-600 hover:underline">
                                    {{ $school->phone }}
                                </a>
                            </div>
                        @endif

                        @foreach ($socialLinks as $label => $url)
                            @if ($url)
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">{{ $label }}</p>
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="mt-2 block break-all text-sm font-semibold text-primary-600 hover:underline">
                                        {{ $url }}
                                    </a>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </article>

                {{-- PUBLIC ADDRESS --}}
                <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="mb-5 border-b pb-3 text-lg font-bold dark:border-gray-700" style="color: {{ $primary }};">
                        School Address
                    </h3>

                    @if (count($addressParts))
                        <p class="text-sm font-medium leading-8 text-gray-800 dark:text-gray-200">
                            {{ implode(', ', $addressParts) }}
                        </p>
                    @endif

                    @if ($school->address)
                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-gray-600 dark:text-gray-300">
                            {{ $school->address }}
                        </p>
                    @endif
                </article>

                {{-- PUBLIC BRANDING --}}
                <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="mb-5 border-b pb-3 text-lg font-bold dark:border-gray-700" style="color: {{ $primary }};">
                        School Branding
                    </h3>

                    <div class="flex flex-wrap gap-6">
                        <div>
                            <p class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500">Primary Color</p>
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-xl border border-gray-300 shadow-sm" style="background-color: {{ $primary }};"></span>
                                <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $primary }}</span>
                            </div>
                        </div>

                        <div>
                            <p class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500">Secondary Color</p>
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-xl border border-gray-300 shadow-sm" style="background-color: {{ $secondary }};"></span>
                                <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $secondary }}</span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        {{-- PRIVATE / ADMINISTRATIVE INFORMATION --}}
        @if ($canViewPrivate)
            <section class="space-y-5">
                <div class="flex items-center gap-3 border-b border-gray-200 pb-3 dark:border-gray-700">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl text-white" style="background-color: {{ $secondary }};">
                        <x-filament::icon icon="heroicon-o-lock-closed" class="h-5 w-5" />
                    </div>
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-gray-950 dark:text-white">
                            Private & Administrative Information
                        </h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Restricted institutional leadership and legal information.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    @foreach ($privateSections as $title => $items)
                        @php $hasItems = collect($items)->contains(fn ($value) => filled($value)); @endphp

                        @if ($hasItems)
                            <article class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm dark:border-amber-900 dark:bg-gray-900">
                                <h3 class="mb-5 border-b border-amber-100 pb-3 text-lg font-bold text-gray-900 dark:border-amber-900 dark:text-white">
                                    {{ $title }}
                                </h3>

                                <div class="space-y-5">
                                    @foreach ($items as $label => $value)
                                        @if (filled($value))
                                            <div>
                                                <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                                    {{ $label }}
                                                </p>
                                                <p class="mt-2 text-sm font-semibold leading-6 text-gray-800 dark:text-gray-200">
                                                    {{ $value }}
                                                </p>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </article>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        @if (!$isEditing)
            <footer class="rounded-xl border border-gray-200 px-5 py-4 text-center dark:border-gray-700">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    {{ $school->name ?: 'Madrasaa Ifaa Islaamaa' }} · Official School Profile
                </p>
            </footer>
        @endif

    </div>
</x-filament-panels::page>

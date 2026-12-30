<div class="employee-management-ui space-y-6">

<style>
/* =========================================================
   MADRASA IFAA ISLAAMAA - EMPLOYEE MANAGEMENT UI
   Scope: Employee Management tabs only
   Brand: #172b4d
   ========================================================= */

.employee-management-ui {
    --employee-brand: #172b4d;
    --employee-brand-soft: #edf2f9;
    --employee-border: #dce3ec;
    --employee-muted: #64748b;
    --employee-surface: #ffffff;
    --employee-radius: 14px;
    color: #172033;
    width: 100%;
    min-width: 0;
    font-size: 14px;
}

.employee-management-ui > * + * {
    margin-top: 1.5rem;
}

.employee-management-ui h3 {
    color: var(--employee-brand);
    font-size: 1.2rem;
    font-weight: 750;
    letter-spacing: -0.025em;
    line-height: 1.5;
}

.employee-management-ui h4 {
    color: var(--employee-brand);
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: -0.01em;
}

.employee-management-ui p {
    line-height: 1.7;
}

.employee-management-ui form {
    padding: 1.5rem;
    border: 1px solid var(--employee-border);
    border-radius: var(--employee-radius);
    background: var(--employee-surface);
    box-shadow: 0 4px 18px rgba(23, 43, 77, .045);
}

.employee-management-ui form section {
    padding-top: .35rem;
    padding-bottom: .35rem;
}

.employee-management-ui label {
    display: grid;
    align-content: start;
    gap: .55rem;
    color: #334155;
    font-size: .875rem;
    font-weight: 600;
    line-height: 1.55;
}

.employee-management-ui input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
.employee-management-ui select,
.employee-management-ui textarea {
    width: 100%;
    min-height: 46px;
    padding: .72rem .9rem;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    background-color: #fff;
    color: #172033;
    font-size: .9rem;
    line-height: 1.5;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .035);
    transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
}

.employee-management-ui textarea {
    min-height: 100px;
    resize: vertical;
}

.employee-management-ui input[type="file"] {
    width: 100%;
    min-height: 48px;
    padding: .65rem;
    border: 1px dashed #aab8ca;
    border-radius: 9px;
    background: #f8fafc;
    font-size: .85rem;
}

.employee-management-ui input:focus,
.employee-management-ui select:focus,
.employee-management-ui textarea:focus {
    border-color: var(--employee-brand);
    outline: none;
    box-shadow: 0 0 0 3px rgba(23, 43, 77, .12);
}

.employee-management-ui input::placeholder,
.employee-management-ui textarea::placeholder {
    color: #94a3b8;
}

.employee-management-ui input[type="checkbox"],
.employee-management-ui input[type="radio"] {
    width: 17px;
    height: 17px;
    accent-color: var(--employee-brand);
}

.employee-management-ui form .grid {
    row-gap: 1.15rem;
    column-gap: 1.15rem;
}

.employee-management-ui form fieldset {
    padding: 1.25rem;
    border-radius: 12px;
    background: #f8fafc;
}

.employee-management-ui form button,
.employee-management-ui > div > button,
.employee-management-ui article button {
    min-height: 40px;
    border-radius: 9px;
    padding: .62rem 1rem;
    font-size: .86rem;
    font-weight: 650;
    transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
}

.employee-management-ui button.bg-primary-600 {
    background: var(--employee-brand);
    border: 1px solid var(--employee-brand);
    color: #fff;
    box-shadow: 0 3px 8px rgba(23, 43, 77, .15);
}

.employee-management-ui button.bg-primary-600:hover {
    background: #243f6c;
    box-shadow: 0 5px 12px rgba(23, 43, 77, .2);
    transform: translateY(-1px);
}

.employee-management-ui button.border,
.employee-management-ui a.border {
    border-color: #cbd5e1;
    background: #fff;
    color: #334155;
}

.employee-management-ui button:disabled {
    cursor: not-allowed;
    opacity: .55;
}

.employee-management-ui a.text-primary-600,
.employee-management-ui button.text-primary-600 {
    color: #244a80;
    font-weight: 700;
}

.employee-management-ui a.text-primary-600:hover,
.employee-management-ui button.text-primary-600:hover {
    color: #102b50;
    text-decoration: underline;
}

.employee-management-ui .overflow-x-auto {
    overflow-x: auto;
    border: 1px solid var(--employee-border);
    border-radius: var(--employee-radius);
    background: #fff;
    box-shadow: 0 3px 14px rgba(23, 43, 77, .04);
}

.employee-management-ui table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: .875rem;
}

.employee-management-ui table thead {
    background: #edf2f8;
}

.employee-management-ui table thead th {
    padding: 1rem 1.1rem;
    color: #334967;
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .055em;
    line-height: 1.5;
    white-space: nowrap;
    border-bottom: 1px solid #d8e1ec;
}

.employee-management-ui table tbody td {
    padding: 1.05rem 1.1rem;
    color: #334155;
    line-height: 1.65;
    vertical-align: middle;
    border-bottom: 1px solid #edf1f5;
}

.employee-management-ui table tbody tr {
    transition: background-color .15s ease;
}

.employee-management-ui table tbody tr:hover {
    background: #f5f8fc;
}

.employee-management-ui table tbody tr:last-child td {
    border-bottom: 0;
}

.employee-management-ui table tbody td .font-medium {
    color: #172b4d;
    font-weight: 700;
}

.employee-management-ui table tbody td .text-xs {
    margin-top: .2rem;
    line-height: 1.55;
}

.employee-management-ui table tbody td span.rounded-full,
.employee-management-ui article > div > span.rounded-full {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 26px;
    padding: .3rem .7rem;
    border: 1px solid #dce5ef;
    border-radius: 999px;
    background: #edf2f8;
    color: #294566;
    font-size: .72rem;
    font-weight: 750;
    white-space: nowrap;
}

.employee-management-ui .flex.flex-wrap.gap-2 {
    gap: .75rem;
    align-items: center;
}

.employee-management-ui .min-w-56 {
    min-height: 46px;
}

.employee-management-ui article {
    padding: 1.35rem;
    border: 1px solid var(--employee-border);
    border-radius: var(--employee-radius);
    background: #fff;
    box-shadow: 0 3px 12px rgba(23, 43, 77, .035);
}

.employee-management-ui article pre {
    max-width: 100%;
    padding: 1rem;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f5f7fa;
    color: #334155;
    font-size: .78rem;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.employee-management-ui nav[role="navigation"] {
    padding: .5rem 0;
}

.employee-management-ui nav[role="navigation"] a,
.employee-management-ui nav[role="navigation"] span {
    border-radius: 8px;
}

.employee-management-ui .text-danger-600 {
    display: block;
    margin-top: .15rem;
    color: #dc2626;
    font-size: .78rem;
    font-weight: 600;
}

.employee-management-ui .text-success-600 {
    color: #15803d;
    font-weight: 700;
}

.employee-management-ui .text-danger-600:not(span) {
    color: #b91c1c;
}

.employee-management-ui [role="status"] {
    border-radius: 12px;
    padding: 1.25rem;
    line-height: 1.7;
}

.employee-management-ui .border-t {
    border-color: #e2e8f0;
}

.employee-management-ui .rounded-xl {
    border-radius: var(--employee-radius);
}

.employee-management-ui .rounded-lg {
    border-radius: 10px;
}

/* Dark mode */
.dark .employee-management-ui {
    color: #e2e8f0;
}

.dark .employee-management-ui h3,
.dark .employee-management-ui h4 {
    color: #e2eaf5;
}

.dark .employee-management-ui form,
.dark .employee-management-ui article,
.dark .employee-management-ui .overflow-x-auto {
    border-color: #334155;
    background: #111c2d;
    box-shadow: none;
}

.dark .employee-management-ui label {
    color: #d3deeb;
}

.dark .employee-management-ui input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
.dark .employee-management-ui select,
.dark .employee-management-ui textarea {
    border-color: #475569;
    background-color: #0f172a;
    color: #e2e8f0;
}

.dark .employee-management-ui input[type="file"] {
    border-color: #475569;
    background: #0f172a;
    color: #e2e8f0;
}

.dark .employee-management-ui form fieldset {
    border-color: #334155;
    background: #0f172a;
}

.dark .employee-management-ui table thead {
    background: #1b2a40;
}

.dark .employee-management-ui table thead th {
    border-color: #334155;
    color: #cbd9eb;
}

.dark .employee-management-ui table tbody td {
    border-color: #29384c;
    color: #d5deea;
}

.dark .employee-management-ui table tbody td .font-medium {
    color: #e5edf8;
}

.dark .employee-management-ui table tbody tr:hover {
    background: #1a2a40;
}

.dark .employee-management-ui article pre {
    border-color: #334155;
    background: #0b1422;
    color: #dbe5f1;
}

.dark .employee-management-ui button.border,
.dark .employee-management-ui a.border {
    border-color: #475569;
    background: #1e293b;
    color: #e2e8f0;
}

.dark .employee-management-ui table tbody td span.rounded-full,
.dark .employee-management-ui article > div > span.rounded-full {
    border-color: #475569;
    background: #26364c;
    color: #dbeafe;
}

.dark .employee-management-ui .border-t {
    border-color: #334155;
}

/* Tablet and mobile */
@media (max-width: 768px) {
    .employee-management-ui form {
        padding: 1rem;
    }

    .employee-management-ui form .grid {
        row-gap: 1rem;
        column-gap: .8rem;
    }

    .employee-management-ui table thead th {
        padding: .85rem;
    }

    .employee-management-ui table tbody td {
        padding: .9rem .85rem;
    }

    .employee-management-ui article {
        padding: 1rem;
    }
}

@media (max-width: 480px) {
    .employee-management-ui input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
    .employee-management-ui select,
    .employee-management-ui textarea {
        min-height: 44px;
        font-size: .86rem;
    }

    .employee-management-ui form {
        padding: .85rem;
    }

    .employee-management-ui button.bg-primary-600 {
        width: 100%;
    }
}
</style>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-semibold">{{ __('Employees') }}</h3>
            <p class="mt-1 text-sm text-gray-500">{{ __('Register teaching and non-teaching staff, and maintain their employment profile.') }}</p>
        </div>
        @can('Create:HrmEmployee')
            <button type="button" wire:click="create" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Register employee') }}</button>
        @endcan
    </div>

    @if ($temporaryCredentials)
        <section class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100" role="status">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h4 class="font-semibold">{{ __('Temporary login credentials') }}</h4>
                    <p class="mt-1">{{ __('Share these credentials with the employee through a secure channel. The employee must change the password at first login.') }}</p>
                    <dl class="mt-3 grid gap-x-6 gap-y-1 sm:grid-cols-2">
                        <div><dt class="font-medium">{{ __('Email') }}</dt><dd>{{ $temporaryCredentials['email'] }}</dd></div>
                        <div><dt class="font-medium">{{ __('Username') }}</dt><dd>{{ $temporaryCredentials['username'] }}</dd></div>
                        <div><dt class="font-medium">{{ __('Temporary password') }}</dt><dd class="select-all font-mono">{{ $temporaryCredentials['password'] }}</dd></div>
                        <div><dt class="font-medium">{{ __('Role') }}</dt><dd>{{ $temporaryCredentials['role'] }}</dd></div>
                    </dl>
                </div>
                <button type="button" wire:click="dismissTemporaryCredentials" class="rounded-lg border border-amber-400 px-3 py-1.5">{{ __('Dismiss') }}</button>
            </div>
        </section>
    @endif

    @if ($formOpen)
        <form wire:submit="save" class="space-y-5 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <section class="space-y-3">
                <h4 class="font-semibold">{{ __('Personal information') }}</h4>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="grid gap-1 text-sm font-medium">{{ __('First name') }}
                        <input wire:model="data.first_name" autocomplete="given-name" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.first_name') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Middle name') }}
                        <input wire:model="data.middle_name" autocomplete="additional-name" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.middle_name') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Last name') }}
                        <input wire:model="data.last_name" autocomplete="family-name" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.last_name') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Gender') }}
                        <select wire:model="data.gender" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('Select') }}</option><option value="female">{{ __('Female') }}</option><option value="male">{{ __('Male') }}</option><option value="other">{{ __('Other') }}</option></select>
                        @error('data.gender') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Date of birth') }}
                        <input type="date" wire:model="data.date_of_birth" max="{{ today()->toDateString() }}" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.date_of_birth') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Phone') }}
                        <input type="tel" wire:model="data.phone" autocomplete="tel" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.phone') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium sm:col-span-2 lg:col-span-3">{{ __('Email') }}
                        <input type="email" wire:model="data.email" autocomplete="email" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.email') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium sm:col-span-2 lg:col-span-3">{{ __('Address') }}
                        <textarea wire:model="data.address" rows="2" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"></textarea>
                        @error('data.address') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                </div>
            </section>

            <section class="space-y-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                <h4 class="font-semibold">{{ __('Employment information') }}</h4>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @if ($editingId)
                        <div class="rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-900"><span class="text-gray-500">{{ __('Department') }}</span><div class="font-medium">{{ $editingEmployee?->department?->name }}</div></div>
                        <div class="rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-900"><span class="text-gray-500">{{ __('Position') }}</span><div class="font-medium">{{ $editingEmployee?->position?->title }}</div></div>
                    @else
                        <label class="grid gap-1 text-sm font-medium">{{ __('Department') }}
                            <select wire:model.live="data.department_id" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('Select a department') }}</option>@foreach ($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
                            @error('data.department_id') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="grid gap-1 text-sm font-medium">{{ __('Position') }}
                            <select wire:model.live="data.position_id" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('Select a position') }}</option>@foreach ($positions as $position)<option value="{{ $position->id }}">{{ $position->title }} · {{ $position->department->name }}{{ $position->is_teaching_position ? ' · '.__('Teaching') : '' }}</option>@endforeach</select>
                            @error('data.position_id') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                        </label>
                    @endif
                    @if (! $this->selectedPositionIsTeaching())
                        <label class="grid gap-1 text-sm font-medium">{{ __('Employee classification') }}
                            <select wire:model="data.employee_category" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="administrative">{{ __('Administrative') }}</option><option value="support_staff">{{ __('Support staff') }}</option><option value="other">{{ __('Other') }}</option></select>
                            @error('data.employee_category') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                        </label>
                    @else
                        <div class="rounded-lg bg-primary-50 p-3 text-sm text-primary-800 dark:bg-primary-950/30 dark:text-primary-200">{{ __('Teaching position: a TEACHER account and TeacherProfile will be created automatically.') }}</div>
                    @endif
                    <label class="grid gap-1 text-sm font-medium">{{ __('Employment type') }}
                        <select wire:model="data.employment_type" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('Select') }}</option><option value="permanent">{{ __('Permanent') }}</option><option value="fixed_term">{{ __('Fixed-term') }}</option><option value="temporary">{{ __('Temporary') }}</option><option value="probation">{{ __('Probation') }}</option><option value="part_time">{{ __('Part-time') }}</option></select>
                        @error('data.employment_type') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Employment status') }}
                        <select wire:model="data.employment_status" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="draft">{{ __('Draft') }}</option><option value="active">{{ __('Active') }}</option>@if ($editingId)<option value="on_leave">{{ __('On leave') }}</option><option value="suspended">{{ __('Suspended') }}</option><option value="separated">{{ __('Separated') }}</option>@endif</select>
                        @error('data.employment_status') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Joining date') }}
                        <input type="date" wire:model="data.joined_on" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.joined_on') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Work location') }}
                        <input wire:model="data.work_location" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        @error('data.work_location') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Supervisor') }}
                        <select wire:model="data.supervisor_id" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('No supervisor') }}</option>@foreach ($supervisors as $supervisor)<option value="{{ $supervisor->id }}">{{ $supervisor->full_name }}</option>@endforeach</select>
                        @error('data.supervisor_id') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                    </label>
                </div>

                @if (! $editingId && ! $this->selectedPositionIsTeaching() && auth()->user()?->can('Assign:HrmEmployeeRole'))
                    <div class="space-y-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                        <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" wire:model.live="data.create_user_account" class="rounded border-gray-300 text-primary-600"> {{ __('Create a system login account') }}</label>
                        @if ($data['create_user_account'])
                            <label class="grid gap-1 text-sm font-medium sm:max-w-sm">{{ __('Account role') }}
                                <select wire:model="data.account_role" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('Select an authorized role') }}</option><option value="HR_OFFICER">{{ __('HR Officer') }}</option><option value="PAYROLL_OFFICER">{{ __('Payroll Officer') }}</option><option value="ATTENDANCE_OFFICER">{{ __('Attendance Officer') }}</option><option value="DEPARTMENT_HEAD">{{ __('Department Head') }}</option></select>
                                @error('data.account_role') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                            </label>
                        @endif
                    </div>
                @endif
            </section>

            <section class="space-y-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                <h4 class="font-semibold">{{ __('Emergency contact') }}</h4>
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="grid gap-1 text-sm font-medium">{{ __('Contact name') }}<input wire:model="data.emergency_contact_name" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error('data.emergency_contact_name') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Contact phone') }}<input wire:model="data.emergency_contact_phone" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error('data.emergency_contact_phone') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                    <label class="grid gap-1 text-sm font-medium">{{ __('Relationship') }}<input wire:model="data.emergency_contact_relationship" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error('data.emergency_contact_relationship') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                </div>
            </section>

            <section class="space-y-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                <div class="flex flex-wrap items-center justify-between gap-2"><h4 class="font-semibold">{{ __('Education and qualification') }}</h4><button type="button" wire:click="addQualification" class="rounded-lg border px-3 py-1.5 text-sm">{{ __('Add qualification') }}</button></div>
                @foreach ($qualifications as $index => $qualification)
                    <fieldset wire:key="qualification-{{ $index }}" class="grid gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700 sm:grid-cols-2 lg:grid-cols-3">
                        <input type="hidden" wire:model="qualifications.{{ $index }}.id">
                        <label class="grid gap-1 text-sm font-medium">{{ __('Education level') }}<input wire:model="qualifications.{{ $index }}.education_level" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error("qualifications.$index.education_level") <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                        <label class="grid gap-1 text-sm font-medium">{{ __('Institution') }}<input wire:model="qualifications.{{ $index }}.institution" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error("qualifications.$index.institution") <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                        <label class="grid gap-1 text-sm font-medium">{{ __('Field of study') }}<input wire:model="qualifications.{{ $index }}.field_of_study" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error("qualifications.$index.field_of_study") <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                        <label class="grid gap-1 text-sm font-medium">{{ __('Qualification') }}<input wire:model="qualifications.{{ $index }}.qualification" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error("qualifications.$index.qualification") <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                        <label class="grid gap-1 text-sm font-medium">{{ __('Graduation year') }}<input type="number" wire:model="qualifications.{{ $index }}.graduation_year" min="1900" max="{{ now()->year }}" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error("qualifications.$index.graduation_year") <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                        <label class="grid gap-1 text-sm font-medium">{{ __('Professional certifications') }}<input wire:model="qualifications.{{ $index }}.professional_certifications" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error("qualifications.$index.professional_certifications") <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
                    </fieldset>
                @endforeach
            </section>

            <div class="flex gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ $editingId ? __('Save changes') : __('Register employee') }}</button>
                <button type="button" wire:click="cancel" class="rounded-lg border px-4 py-2 text-sm">{{ __('Cancel') }}</button>
            </div>
        </form>
    @endif

    <section x-data="{ filtersOpen: true }" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ __('Employee Filters') }}</h4>
                <p class="mt-1 text-xs text-gray-500">{{ __('Search and narrow the employee list using the options below.') }}</p>
            </div>
            <button type="button" @click="filtersOpen = !filtersOpen"
                :aria-expanded="filtersOpen.toString()"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span x-show="filtersOpen">{{ __('Hide Filters') }}</span>
                <span x-show="!filtersOpen" x-cloak>{{ __('Show Filters') }}</span>
                <svg x-show="filtersOpen" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 15-6-6-6 6"/></svg>
                <svg x-show="!filtersOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
            </button>
        </div>
        <div x-show="filtersOpen" x-cloak x-transition
            class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-3 dark:border-gray-700 dark:bg-gray-900">
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Search employees') }}
                <input wire:model.live.debounce.300ms="search" placeholder="{{ __('Name, employee number or email') }}"
                    class="min-h-12 w-full rounded-xl border-gray-300 px-4 py-3 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Employment status') }}
                <select wire:model.live="statusFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach (['draft', 'active', 'on_leave', 'suspended', 'resigned', 'terminated', 'retired', 'separated'] as $status)
                        <option value="{{ $status }}">{{ __(ucwords(str_replace('_', ' ', $status))) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Classification') }}
                <select wire:model.live="categoryFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All classifications') }}</option>
                    @foreach (['teaching', 'administrative', 'support_staff', 'other'] as $category)
                        <option value="{{ $category }}">{{ __(ucwords(str_replace('_', ' ', $category))) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Department') }}
                <select wire:model.live="departmentFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All departments') }}</option>
                    @foreach ($filterDepartments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Position') }}
                <select wire:model.live="positionFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All positions') }}</option>
                    @foreach ($filterPositions as $position)
                        <option value="{{ $position->id }}">{{ $position->title }}{{ $position->department ? ' · '.$position->department->name : '' }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end">
                <button type="button" wire:click="clearFilters"
                    class="min-h-12 w-full rounded-xl border border-gray-300 px-4 py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                    {{ __('Clear all filters') }}
                </button>
            </div>
        </div>
    </section>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full min-w-[1000px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900"><tr><th class="p-3">{{ __('Employee') }}</th><th class="p-3">{{ __('Department / Position') }}</th><th class="p-3">{{ __('Classification') }}</th><th class="p-3">{{ __('Employment status') }}</th><th class="p-3">{{ __('System account') }}</th><th class="p-3">{{ __('Documents') }}</th><th class="p-3"></th></tr></thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($employees as $employee)
                    <tr>
                        <td class="p-3"><div class="font-medium">{{ $employee->full_name }}</div><div class="text-xs text-gray-500">{{ $employee->employee_number }} · {{ $employee->email ?? __('No email') }}</div></td>
                        <td class="p-3">{{ $employee->department->name }}<div class="text-xs text-gray-500">{{ $employee->position->title }}</div></td>
                        <td class="p-3">{{ __(ucwords(str_replace('_', ' ', $employee->employee_category))) }}</td>
                        <td class="p-3"><span class="rounded-full bg-gray-100 px-2 py-1 text-xs dark:bg-gray-800">{{ __(ucwords(str_replace('_', ' ', $employee->employment_status))) }}</span></td>
                        <td class="p-3">{{ $employee->user ? __('Enabled') : __('Not created') }}</td>
                        <td class="p-3">{{ $employee->documents_count }}</td>
                        <td class="p-3 text-right">@can('Update:HrmEmployee') <button type="button" wire:click="edit({{ $employee->id }})" class="text-primary-600">{{ __('Edit') }}</button> @endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-gray-500">{{ __('No employees found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $employees->links() }}
</div>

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
            <h3 class="text-base font-semibold">{{ __('Employee Documents') }}</h3>
            <p class="mt-1 text-sm text-gray-500">{{ __('Documents stay in private storage. Viewing, downloading and verification are separately permission controlled.') }}</p>
        </div>
        @can('Upload:HrmEmployeeDocument')
            <button type="button" wire:click="create" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Upload document') }}</button>
        @endcan
    </div>

    @if ($formOpen)
        <form wire:submit="save" class="grid gap-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700 md:grid-cols-2">
            <label class="grid gap-1 text-sm font-medium">{{ __('Employee') }}
                <select wire:model.live="data.employee_id" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('Select an employee') }}</option>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->full_name }} · {{ $employee->employee_number }}</option>@endforeach</select>
                @error('data.employee_id') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>
            <label class="grid gap-1 text-sm font-medium">{{ __('Document type') }}
                <select wire:model.live="data.document_type" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="identity">{{ __('Identity document') }}</option><option value="education_certificate">{{ __('Education certificate') }}</option><option value="cv">{{ __('CV') }}</option><option value="employment_contract">{{ __('Employment contract') }}</option><option value="appointment_letter">{{ __('Appointment letter') }}</option><option value="training_certificate">{{ __('Training certificate') }}</option><option value="medical_supporting">{{ __('Medical/supporting document') }}</option>@can('Upload:DisciplinaryDocument')<option value="disciplinary">{{ __('Disciplinary document') }}</option>@endcan<option value="promotion_letter">{{ __('Promotion letter') }}</option><option value="transfer_letter">{{ __('Transfer letter') }}</option><option value="separation">{{ __('Separation document') }}</option><option value="other">{{ __('Other') }}</option></select>
                @error('data.document_type') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>
            <label class="grid gap-1 text-sm font-medium">{{ __('Document title') }}
                <input wire:model="data.title" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900" maxlength="180">
                @error('data.title') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>
            <label class="grid gap-1 text-sm font-medium">{{ __('Replace a previous version (optional)') }}
                <select wire:model="data.previous_document_id" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ __('New document') }}</option>@foreach ($replacementOptions as $option)<option value="{{ $option->id }}">{{ $option->title }} · v{{ $option->version_number }}</option>@endforeach</select>
                @error('data.previous_document_id') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>
            <label class="grid gap-1 text-sm font-medium">{{ __('Issue date') }}<input type="date" wire:model="data.issue_date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error('data.issue_date') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
            <label class="grid gap-1 text-sm font-medium">{{ __('Expiry date') }}<input type="date" wire:model="data.expiry_date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">@error('data.expiry_date') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
            <label class="grid gap-1 text-sm font-medium md:col-span-2">{{ __('File (PDF, JPG, PNG, DOC or DOCX; max 10 MB)') }}
                <input type="file" wire:model="uploadFile" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="rounded-lg border border-gray-300 p-2 text-sm dark:border-gray-700">
                <span wire:loading wire:target="uploadFile" class="text-xs text-gray-500">{{ __('Uploading file…') }}</span>
                @error('uploadFile') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>
            <label class="grid gap-1 text-sm font-medium md:col-span-2">{{ __('Notes') }}<textarea wire:model="data.notes" rows="2" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"></textarea>@error('data.notes') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror</label>
            <div class="flex gap-2 md:col-span-2">
                <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Save document') }}</button>
                <button type="button" wire:click="$set('formOpen', false)" class="rounded-lg border px-4 py-2 text-sm">{{ __('Cancel') }}</button>
            </div>
        </form>
    @endif

    <section x-data="{ filtersOpen: true }" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ __('Employee Document Filters') }}</h4>
                <p class="mt-1 text-xs text-gray-500">{{ __('Search documents and filter by verification, type and expiry.') }}</p>
            </div>
            <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()"
                class="min-h-10 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200">
                <span x-show="filtersOpen">{{ __('Hide Filters') }}</span>
                <span x-show="!filtersOpen" x-cloak>{{ __('Show Filters') }}</span>
            </button>
        </div>
        <div x-show="filtersOpen" x-cloak x-transition
            class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-4 dark:border-gray-700 dark:bg-gray-900">
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Search documents or employees') }}
                <input wire:model.live.debounce.300ms="search" placeholder="{{ __('Document title, employee name or number') }}"
                    class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Verification status') }}
                <select wire:model.live="statusFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All verification states') }}</option>
                    <option value="pending">{{ __('Pending') }}</option>
                    <option value="verified">{{ __('Verified') }}</option>
                    <option value="rejected">{{ __('Rejected') }}</option>
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Document type') }}
                <select wire:model.live="documentTypeFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All document types') }}</option>
                    @foreach (['identity', 'education_certificate', 'cv', 'employment_contract', 'appointment_letter', 'training_certificate', 'medical_supporting', 'promotion_letter', 'transfer_letter', 'separation', 'other'] as $type)
                        <option value="{{ $type }}">{{ __(ucwords(str_replace('_', ' ', $type))) }}</option>
                    @endforeach
                    @can('View:DisciplinaryCase')
                        <option value="disciplinary">{{ __('Disciplinary') }}</option>
                    @endcan
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Expiry status') }}
                <select wire:model.live="expiryFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All expiry states') }}</option>
                    <option value="expired">{{ __('Expired') }}</option>
                    <option value="expiring_soon">{{ __('Expiring within 30 days') }}</option>
                    <option value="valid">{{ __('Valid (more than 30 days)') }}</option>
                    <option value="no_expiry">{{ __('No expiry date') }}</option>
                </select>
            </label>
            <div class="sm:col-span-2 xl:col-span-4">
                <button type="button" wire:click="clearFilters"
                    class="min-h-11 rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                    {{ __('Clear all filters') }}
                </button>
            </div>
        </div>
    </section>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full min-w-[1000px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900"><tr><th class="p-3">{{ __('Employee') }}</th><th class="p-3">{{ __('Document') }}</th><th class="p-3">{{ __('Version') }}</th><th class="p-3">{{ __('Expiry') }}</th><th class="p-3">{{ __('Verification') }}</th><th class="p-3">{{ __('Uploaded by') }}</th><th class="p-3"></th></tr></thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($documents as $document)
                    <tr>
                        <td class="p-3"><div class="font-medium">{{ $document->employee->full_name }}</div><div class="text-xs text-gray-500">{{ $document->employee->employee_number }}</div></td>
                        <td class="p-3"><div class="font-medium">{{ $document->title }}</div><div class="text-xs text-gray-500">{{ __(ucwords(str_replace('_', ' ', $document->document_type))) }}</div></td>
                        <td class="p-3">v{{ $document->version_number }}</td>
                        <td class="p-3">{{ $document->expiry_date?->format('Y-m-d') ?? '—' }}</td>
                        <td class="p-3"><span class="rounded-full bg-gray-100 px-2 py-1 text-xs dark:bg-gray-800">{{ __(ucfirst($document->verification_status)) }}</span>@if ($document->verifier)<div class="mt-1 text-xs text-gray-500">{{ $document->verifier->name }}</div>@endif</td>
                        <td class="p-3">{{ $document->uploader?->name ?? '—' }}</td>
                        <td class="p-3 text-right">
                            <div class="flex flex-wrap justify-end gap-2">
                                @can('Download:HrmEmployeeDocument') <a href="{{ route('admin.hrm.employee-documents.download', [$document->employee, $document]) }}" class="text-primary-600">{{ __('Download') }}</a> @endcan
                                @if ($document->verification_status === 'pending')
                                    @can('Verify:HrmEmployeeDocument')
                                        <button type="button" wire:click="verify({{ $document->id }}, 'verified')" class="text-success-600">{{ __('Verify') }}</button>
                                        <button type="button" wire:click="verify({{ $document->id }}, 'rejected')" class="text-danger-600">{{ __('Reject') }}</button>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-gray-500">{{ __('No employee documents found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $documents->links() }}
</div>

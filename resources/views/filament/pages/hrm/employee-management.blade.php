<x-filament-panels::page>
<style>
/* EMPLOYEE MANAGEMENT PAGE-ONLY STYLES */
/* =========================================================
   MADRASA IFAA ISLAAMAA
   EMPLOYEE MANAGEMENT - DEDICATED UI
   Scope: Employee Management page only
   Brand: #172b4d
   ========================================================= */

.employee-management-page {
    --employee-brand: #172b4d;
    --employee-brand-hover: #243f6c;
    --employee-border: #dce3ec;
    --employee-muted: #64748b;
    --employee-surface: #ffffff;
    --employee-soft: #f5f8fc;
    width: 100%;
    min-width: 0;
    color: #172033;
}

.employee-management-page .employee-management-ui {
    width: 100%;
    min-width: 0;
    color: #172033;
    font-size: .9rem;
}

.employee-management-page .employee-management-ui > * + * {
    margin-top: 1.5rem;
}

/* Headings and readable text */
.employee-management-page .employee-management-ui h2,
.employee-management-page .employee-management-ui h3 {
    color: var(--employee-brand);
    font-weight: 750;
    letter-spacing: -.02em;
    line-height: 1.5;
}

.employee-management-page .employee-management-ui h3 {
    font-size: 1.2rem;
}

.employee-management-page .employee-management-ui h4 {
    color: #263b59;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.5;
}

.employee-management-page .employee-management-ui p {
    line-height: 1.7;
}

.employee-management-page .employee-management-ui .text-xs {
    line-height: 1.55;
}

/* Forms */
.employee-management-page .employee-management-ui form {
    display: block;
    padding: 1.5rem;
    border: 1px solid var(--employee-border);
    border-radius: 14px;
    background: var(--employee-surface);
    box-shadow: 0 4px 18px rgba(23, 43, 77, .045);
}

.employee-management-page .employee-management-ui form > * + * {
    margin-top: 1.15rem;
}

.employee-management-page .employee-management-ui label {
    display: grid;
    align-content: start;
    gap: .55rem;
    color: #334155;
    font-size: .875rem;
    font-weight: 650;
    line-height: 1.55;
}

.employee-management-page .employee-management-ui input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
.employee-management-page .employee-management-ui select,
.employee-management-page .employee-management-ui textarea {
    width: 100%;
    min-height: 47px;
    padding: .75rem .95rem;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    background: #fff;
    color: #172033;
    font-size: .9rem;
    line-height: 1.5;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .035);
    transition: border-color .18s ease, box-shadow .18s ease;
}

.employee-management-page .employee-management-ui textarea {
    min-height: 110px;
    resize: vertical;
}

.employee-management-page .employee-management-ui input[type="file"] {
    width: 100%;
    min-height: 48px;
    padding: .7rem;
    border: 1px dashed #aab8ca;
    border-radius: 9px;
    background: #f8fafc;
    font-size: .85rem;
}

.employee-management-page .employee-management-ui input:focus,
.employee-management-page .employee-management-ui select:focus,
.employee-management-page .employee-management-ui textarea:focus {
    border-color: var(--employee-brand);
    outline: none;
    box-shadow: 0 0 0 3px rgba(23, 43, 77, .13);
}

.employee-management-page .employee-management-ui input::placeholder,
.employee-management-page .employee-management-ui textarea::placeholder {
    color: #94a3b8;
}

.employee-management-page .employee-management-ui input[type="checkbox"],
.employee-management-page .employee-management-ui input[type="radio"] {
    width: 17px;
    height: 17px;
    accent-color: var(--employee-brand);
}

.employee-management-page .employee-management-ui form .grid {
    row-gap: 1.25rem;
    column-gap: 1.25rem;
}

.employee-management-page .employee-management-ui fieldset {
    min-width: 0;
    padding: 1.25rem;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
}

.employee-management-page .employee-management-ui legend {
    padding: 0 .5rem;
    color: var(--employee-brand);
    font-weight: 750;
}

/* Search and filters */
.employee-management-page .employee-management-ui .flex.flex-wrap {
    gap: .85rem;
    align-items: end;
}

.employee-management-page .employee-management-ui .min-w-56 {
    min-height: 47px;
}

.employee-management-page .employee-management-ui form input,
.employee-management-page .employee-management-ui form select {
    box-sizing: border-box;
}

/* Tables */
.employee-management-page .employee-management-ui .overflow-x-auto {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    border: 1px solid var(--employee-border);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 3px 14px rgba(23, 43, 77, .04);
}

.employee-management-page .employee-management-ui table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: .75rem;
}

.employee-management-page .employee-management-ui table thead {
    background: linear-gradient(105deg, #173f70 0%, #1e5f9b 55%, #2699d3 100%);
}

.employee-management-page .employee-management-ui table thead th {
    padding: .72rem .85rem;
    border-bottom: 1px solid rgb(255 255 255 / 22%);
    color: #fff;
    font-size: .62rem;
    font-weight: 750;
    letter-spacing: .06em;
    line-height: 1.5;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.employee-management-page .employee-management-ui table tbody td {
    padding: .72rem .85rem;
    border-bottom: 1px solid #edf1f5;
    color: #334155;
    line-height: 1.55;
    vertical-align: middle;
}

.employee-management-page .employee-management-ui table tbody tr {
    background: #fff;
    transition: background-color .18s ease, box-shadow .18s ease;
}

.employee-management-page .employee-management-ui table tbody tr:nth-child(even) {
    background: #f8fafc;
}

.employee-management-page .employee-management-ui table tbody tr:hover {
    background: #edf5fc;
    box-shadow: inset 3px 0 #365b91;
}

.employee-management-page .employee-management-ui table tbody tr:last-child td {
    border-bottom: 0;
}

.employee-management-page .employee-management-ui table tbody td .font-medium {
    color: var(--employee-brand);
    font-weight: 700;
}

.employee-management-page .employee-management-ui table tbody td .text-xs {
    margin-top: .2rem;
    color: var(--employee-muted);
}

/* Status badges */
.employee-management-page .employee-management-ui table tbody td span.rounded-full,
.employee-management-page .employee-management-ui article span.rounded-full {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 26px;
    padding: .3rem .7rem;
    border: 1px solid #dce5ef;
    border-radius: 999px;
    background: #edf2f8;
    color: #294566;
    font-size: .73rem;
    font-weight: 750;
    line-height: 1.35;
    white-space: nowrap;
}

/* Buttons and actions */
.employee-management-page .employee-management-ui button,
.employee-management-page .employee-management-ui a {
    transition: background-color .16s ease, border-color .16s ease,
                color .16s ease, box-shadow .16s ease;
}

.employee-management-page .employee-management-ui form button,
.employee-management-page .employee-management-ui article button,
.employee-management-page .employee-management-ui > div > button {
    min-height: 40px;
    padding: .62rem 1rem;
    border-radius: 9px;
    font-size: .86rem;
    font-weight: 700;
}

.employee-management-page .employee-management-ui button.bg-primary-600 {
    border: 1px solid var(--employee-brand);
    background: var(--employee-brand);
    color: #fff;
    box-shadow: 0 3px 8px rgba(23, 43, 77, .15);
}

.employee-management-page .employee-management-ui button.bg-primary-600:hover {
    background: var(--employee-brand-hover);
    box-shadow: 0 5px 12px rgba(23, 43, 77, .2);
}

.employee-management-page .employee-management-ui button:disabled {
    cursor: not-allowed;
    opacity: .55;
}

.employee-management-page .employee-management-ui a.text-primary-600,
.employee-management-page .employee-management-ui button.text-primary-600 {
    color: #244a80;
    font-weight: 700;
}

.employee-management-page .employee-management-ui a.text-primary-600:hover,
.employee-management-page .employee-management-ui button.text-primary-600:hover {
    color: #102b50;
    text-decoration: underline;
}

/* History cards and structured data */
.employee-management-page .employee-management-ui article {
    padding: 1.35rem;
    border: 1px solid var(--employee-border);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(23, 43, 77, .035);
}

.employee-management-page .employee-management-ui article pre {
    max-width: 100%;
    padding: 1rem;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f5f7fa;
    color: #334155;
    font-size: .78rem;
    line-height: 1.7;
}

/* Pagination and validation */
.employee-management-page .employee-management-ui nav[role="navigation"] {
    padding: .75rem 0;
}

.employee-management-page .employee-management-ui nav[role="navigation"] a,
.employee-management-page .employee-management-ui nav[role="navigation"] span {
    border-radius: 8px;
}

.employee-management-page .employee-management-ui .text-danger-600 {
    display: block;
    margin-top: .2rem;
    color: #dc2626;
    font-size: .78rem;
    font-weight: 650;
}

/* Dark mode */
.dark .employee-management-page .employee-management-ui {
    color: #e2e8f0;
}

.dark .employee-management-page .employee-management-ui form,
.dark .employee-management-page .employee-management-ui article,
.dark .employee-management-page .employee-management-ui .overflow-x-auto {
    border-color: #334155;
    background: #111827;
}

.dark .employee-management-page .employee-management-ui label,
.dark .employee-management-page .employee-management-ui h4 {
    color: #dbe5f2;
}

.dark .employee-management-page .employee-management-ui input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
.dark .employee-management-page .employee-management-ui select,
.dark .employee-management-page .employee-management-ui textarea {
    border-color: #475569;
    background: #0f172a;
    color: #e2e8f0;
}

.dark .employee-management-page .employee-management-ui fieldset,
.dark .employee-management-page .employee-management-ui input[type="file"] {
    border-color: #475569;
    background: #1e293b;
}

.dark .employee-management-page .employee-management-ui table thead {
    background: linear-gradient(105deg, #173f70 0%, #1e5f9b 55%, #2699d3 100%);
}

.dark .employee-management-page .employee-management-ui table thead th {
    border-color: rgb(255 255 255 / 22%);
    color: #fff;
}

.dark .employee-management-page .employee-management-ui table tbody td {
    border-color: #263449;
    color: #cbd5e1;
}

.dark .employee-management-page .employee-management-ui table tbody td:first-child {
    color: #bfdbfe;
}

.dark .employee-management-page .employee-management-ui table tbody tr {
    background: #111827;
}

.dark .employee-management-page .employee-management-ui table tbody tr:nth-child(even) {
    background: #172033;
}

.dark .employee-management-page .employee-management-ui table tbody tr:hover {
    background: #1e293b;
    box-shadow: inset 3px 0 #7398c5;
}

.dark .employee-management-page .employee-management-ui article pre {
    border-color: #334155;
    background: #0f172a;
    color: #cbd5e1;
}

/* Tablet and mobile */
@media (max-width: 768px) {
    .employee-management-page .employee-management-ui form {
        padding: 1rem;
    }

    .employee-management-page .employee-management-ui form .grid {
        row-gap: 1rem;
        column-gap: .85rem;
    }

    .employee-management-page .employee-management-ui fieldset {
        padding: 1rem;
    }

    .employee-management-page .employee-management-ui table thead th {
        padding: .7rem .75rem;
    }

    .employee-management-page .employee-management-ui table tbody td {
        padding: .7rem .75rem;
    }

    .employee-management-page .employee-management-ui article {
        padding: 1rem;
    }
}

@media (max-width: 480px) {
    .employee-management-page .employee-management-ui form {
        padding: .85rem;
        border-radius: 11px;
    }

    .employee-management-page .employee-management-ui input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
    .employee-management-page .employee-management-ui select {
        min-height: 44px;
    }
}

</style>

<div class="employee-management-page hrm-workspace">
    <div class="space-y-5">
        <div class="hrm-workspace-header rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">{{ $this->pageTitle() }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('HRM workspaces are organized by task. Each tab has its own access permission.') }}</p>
                </div>
                <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">
                    {{ __('HRM task workspace') }}
                </span>
            </div>
        </div>

        <div class="hrm-workspace-navigation flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="{{ $this->pageTitle() }}">
            @foreach ($this->visibleTabs() as $key => $tab)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                    wire:click="setActiveTab('{{ $key }}')"
                    @class([
                        'hrm-workspace-tab shrink-0 rounded-lg border px-3 py-2 text-sm font-medium transition',
                        'is-active border-primary-600 bg-primary-600 text-white' => $activeTab === $key,
                        'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' => $activeTab !== $key,
                    ])
                >
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

        @php($tab = $this->activeTabContent())
        <div class="hrm-workspace-content min-w-0">
            @if ($component = $this->activeTabComponent())
                @livewire($component, [], key('hrm-tab-'.$activeTab))
            @else
                <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900" role="tabpanel">
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $tab['label'] }}</h3>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $tab['description'] }}</p>
                    <div class="mt-5 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-400">
                        {{ __('This tab is registered in the HRM foundation. Its workflow and records will be added in the matching implementation phase.') }}
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
</x-filament-panels::page>

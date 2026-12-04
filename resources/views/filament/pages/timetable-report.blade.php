
<x-filament-panels::page>
    <style>
        /* ================= SCREEN LAYOUT ================= */

        .tr-report {
            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .tr-panel,
        .tr-card {
            width: 100%;
            min-width: 0;
            padding: 18px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 1px 3px rgb(0 0 0 / 5%);
        }

        .dark .tr-panel,
        .dark .tr-card {
            background: #111827;
            border-color: #374151;
        }

        .tr-header,
        .tr-results-heading,
        .tr-card-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
        }

        .tr-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .tr-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 15px;
            border: 0;
            border-radius: 8px;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .tr-button:hover {
            filter: brightness(.92);
        }

        .tr-button-print { background: #374151; }
        .tr-button-pdf { background: #be123c; }
        .tr-button-excel { background: #047857; }

        .tr-filters {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
        }

        .tr-filter {
            min-width: 0;
        }

        .tr-filter label {
            display: block;
            margin-bottom: 7px;
            color: #4b5563;
            font-size: 12px;
            font-weight: 700;
        }

        .dark .tr-filter label {
            color: #d1d5db;
        }

        .tr-filter select {
            width: 100%;
            min-width: 0;
            height: 42px;
            padding: 0 10px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            color: #111827;
            font-size: 13px;
        }

        .dark .tr-filter select {
            border-color: #4b5563;
            background: #1f2937;
            color: #fff;
        }

        .tr-count {
            padding: 8px 13px;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 13px;
            font-weight: 800;
        }

        .tr-card {
            overflow: hidden;
        }

        .tr-card-heading {
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .tr-card-title {
            color: #111827;
            font-size: 19px;
            font-weight: 800;
        }

        .dark .tr-card-title {
            color: #fff;
        }

        .tr-card-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 18px;
            margin-top: 7px;
            color: #6b7280;
            font-size: 12px;
        }

        .tr-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .tr-status-published {
            border: 1px solid #bbf7d0;
            background: #dcfce7;
            color: #166534;
        }

        .tr-status-draft {
            border: 1px solid #fde68a;
            background: #fef3c7;
            color: #92400e;
        }

        .tr-publish-info,
        .tr-draft-info {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 25px;
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 11px;
        }

        .tr-publish-info {
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            color: #166534;
        }

        .tr-draft-info {
            border: 1px solid #fde68a;
            background: #fffbeb;
            color: #92400e;
        }

        .tr-table-scroll {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            -webkit-overflow-scrolling: touch;
        }

        .tr-table {
            width: 100%;
            min-width: 900px;
            table-layout: fixed;
            border-collapse: collapse;
            background: #fff;
        }

        .tr-table th,
        .tr-table td {
            padding: 10px 7px;
            border: 1px solid #d1d5db;
            text-align: center;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .tr-table thead th {
            background: #e5e7eb;
            color: #111827;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .tr-table .tr-time {
            width: 125px;
            background: #f3f4f6;
            color: #111827;
            font-size: 11px;
            font-weight: 800;
        }

        .tr-table .tr-lesson {
            min-width: 120px;
            height: 72px;
        }

        .tr-subject {
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 800;
            line-height: 1.35;
        }

        .tr-teacher {
            margin-top: 5px;
            color: #4b5563;
            font-size: 10px;
            line-height: 1.3;
        }

        .tr-room {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 6px;
            border-radius: 4px;
            background: #f3f4f6;
            color: #4b5563;
            font-size: 9px;
        }

        .tr-empty-cell {
            color: #9ca3af;
            font-size: 13px;
        }

        .tr-card-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 12px;
            padding-top: 9px;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 11px;
            font-weight: 700;
        }

        .tr-empty-state {
            padding: 40px 20px;
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            background: #fff;
            text-align: center;
        }

        /* ================= RESPONSIVE ================= */

        @media (max-width: 1100px) {
            .tr-filters {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .tr-panel,
            .tr-card {
                padding: 12px;
            }

            .tr-filters {
                grid-template-columns: 1fr;
            }

            .tr-actions {
                width: 100%;
            }

            .tr-button {
                flex: 1 1 auto;
            }

            .tr-card-title {
                font-size: 16px;
            }
        }

        /* ================= PRINT / PDF ================= */

        @page {
            size: A4 landscape;
            margin: 9mm;
        }

        @media print {
            html,
            body {
                width: 100% !important;
                background: #fff !important;
                color: #000 !important;
                font-size: 10px !important;
            }

            .no-print,
            .fi-sidebar,
            .fi-topbar,
            .fi-breadcrumbs,
            .fi-header,
            .fi-footer,
            .fi-page-header,
            .fi-notifications,
            [data-filament-main-sidebar],
            [data-filament-topbar] {
                display: none !important;
            }

            .fi-body,
            .fi-main,
            .fi-page,
            .fi-page-content,
            .fi-page-content-ctn,
            .tr-report {
                width: 100% !important;
                max-width: none !important;
                min-width: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                box-shadow: none !important;
            }

            .tr-report {
                display: block !important;
            }

            .tr-results-heading {
                margin-bottom: 10px !important;
            }

            .tr-results-heading h3 {
                color: #000 !important;
                font-size: 15px !important;
            }

            .tr-count {
                border: 1px solid #777 !important;
                background: #fff !important;
                color: #000 !important;
            }

            .tr-card {
                display: block !important;
                width: 100% !important;
                max-width: none !important;
                min-width: 0 !important;
                overflow: visible !important;
                margin: 0 0 0 0 !important;
                padding: 8px !important;
                border: 1px solid #777 !important;
                border-radius: 0 !important;
                background: #fff !important;
                box-shadow: none !important;
                break-after: page;
                page-break-after: always;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .tr-card:last-child {
                break-after: auto !important;
                page-break-after: auto !important;
            }

            .tr-card-title,
            .tr-card-meta,
            .tr-subject,
            .tr-teacher,
            .tr-room,
            .tr-card-footer {
                color: #000 !important;
            }

            .tr-card-title {
                font-size: 16px !important;
            }

            .tr-status,
            .tr-publish-info,
            .tr-draft-info {
                padding: 5px 7px !important;
                border: 1px solid #777 !important;
                background: #fff !important;
                color: #000 !important;
                font-size: 9px !important;
            }

            .tr-table-scroll {
                width: 100% !important;
                max-width: none !important;
                overflow: visible !important;
                border: 0 !important;
            }

            .tr-table {
                width: 100% !important;
                min-width: 0 !important;
                table-layout: fixed !important;
                border-collapse: collapse !important;
                font-size: 8px !important;
            }

            .tr-table th,
            .tr-table td {
                padding: 5px 3px !important;
                border: 1px solid #777 !important;
                color: #000 !important;
                overflow-wrap: anywhere !important;
            }

            .tr-table thead th,
            .tr-table .tr-time {
                background: #e5e7eb !important;
                color: #000 !important;
                print-color-adjust: exact !important;
                -webkit-print-color-adjust: exact !important;
            }

            .tr-table .tr-time {
                width: 105px !important;
                font-size: 8px !important;
            }

            .tr-table .tr-lesson {
                min-width: 0 !important;
                height: 58px !important;
            }

            .tr-subject,
            .tr-teacher,
            .tr-room {
                font-size: 8px !important;
            }

            .tr-room {
                border: 1px solid #aaa !important;
                background: #fff !important;
            }

            .tr-card-footer {
                margin-top: 7px !important;
                padding-top: 5px !important;
                border-color: #999 !important;
            }

            .tr-empty-state {
                border: 1px solid #999 !important;
                color: #000 !important;
            }

            a {
                color: #000 !important;
                text-decoration: none !important;
            }
        }
    </style>

    <div class="tr-report">

        {{-- REPORT HEADER AND ACTIONS --}}
        <div class="tr-panel no-print">
            <div class="tr-header">
                <div>
                    <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">
                        Timetable Report
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        School weekly timetable overview and reports
                    </p>
                </div>

                <div class="tr-actions">
                    <button
                        type="button"
                        onclick="window.print()"
                        class="tr-button tr-button-print"
                    >
                        Print Report
                    </button>

                    <button
                        type="button"
                        onclick="window.print()"
                        class="tr-button tr-button-pdf"
                    >
                        Save as PDF
                    </button>

                    <a
                        href="{{ route('admin.timetable-report.xlsx', array_filter([
                            'academicYearId' => $this->academicYearId,
                            'termId' => $this->termId,
                            'gradeId' => $this->gradeId,
                            'sectionId' => $this->sectionId,
                            'status' => $this->status,
                        ], fn ($value) => $value !== null && $value !== '')) }}"
                        class="tr-button tr-button-excel"
                    >
                        Export Excel
                    </a>
                </div>
            </div>
        </div>

        {{-- FILTERS --}}
        <div class="tr-panel no-print">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-gray-900 dark:text-white">
                        Report Filters
                    </h3>

                    <p class="mt-1 text-xs text-gray-500">
                        Filter timetables by academic year, term, grade, section and status.
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="clearFilters"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    Clear Filters
                </button>
            </div>

            <div class="tr-filters">
                <div class="tr-filter">
                    <label for="tr-academic-year">Academic Year</label>
                    <select id="tr-academic-year" wire:model.live="academicYearId">
                        <option value="">All Academic Years</option>
                        @foreach ($this->getAcademicYearOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="tr-filter">
                    <label for="tr-term">Semester / Term</label>
                    <select id="tr-term" wire:model.live="termId">
                        <option value="">All Terms</option>
                        @foreach ($this->getTermOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="tr-filter">
                    <label for="tr-grade">Grade</label>
                    <select id="tr-grade" wire:model.live="gradeId">
                        <option value="">All Grades</option>
                        @foreach ($this->getGradeOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="tr-filter">
                    <label for="tr-section">Section</label>
                    <select id="tr-section" wire:model.live="sectionId">
                        <option value="">All Sections</option>
                        @foreach ($this->getSectionOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="tr-filter">
                    <label for="tr-status">Timetable Status</label>
                    <select id="tr-status" wire:model.live="status">
                        <option value="all">All Timetables</option>
                        <option value="published">Published Only</option>
                        <option value="draft">Draft Only</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- REPORT SUMMARY --}}
        <div class="tr-results-heading">
            <div>
                <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">
                    Timetable Records
                </h3>

                <p class="text-xs text-gray-500">
                    Weekly teaching schedule: Monday to Saturday
                </p>
            </div>

            <div class="tr-count">
                {{ $timetables->count() }} Timetable(s)
            </div>
        </div>

        {{-- TIMETABLE CARDS --}}
        @forelse ($timetables as $timetable)
            <section class="tr-card" wire:key="timetable-report-{{ $timetable->id }}">

                <div class="tr-card-heading">
                    <div>
                        <h3 class="tr-card-title">
                            {{ $timetable->section?->grade?->name ?? 'Grade' }}
                            - {{ $timetable->section?->name ?? 'Section' }}
                        </h3>

                        <div class="tr-card-meta">
                            <span>
                                Academic Year:
                                <strong>{{ $timetable->academicYear?->name ?? '-' }}</strong>
                            </span>

                            <span>
                                Term:
                                <strong>{{ $timetable->term?->name ?? '-' }}</strong>
                            </span>
                        </div>
                    </div>

                    <span class="tr-status {{ $timetable->isPublished() ? 'tr-status-published' : 'tr-status-draft' }}">
                        {{ $timetable->isPublished() ? 'Published' : 'Draft' }}
                    </span>
                </div>

                {{-- PUBLICATION INFORMATION --}}
                @if ($timetable->isPublished())
                    <div class="tr-publish-info">
                        <span>
                            <strong>Published by:</strong>
                            {{ $timetable->publisher?->name ?? 'Unknown' }}
                        </span>

                        <span>
                            <strong>Published at:</strong>
                            {{ $timetable->published_at?->format('d M Y, h:i A') ?? '-' }}
                        </span>
                    </div>
                @else
                    <div class="tr-draft-info">
                        This timetable has not been published yet.
                    </div>
                @endif

                {{-- WEEKLY TIMETABLE --}}
                @if ($timetable->entries->isEmpty())
                    <div class="tr-empty-state">
                        <p class="font-bold">No timetable entries found.</p>
                    </div>
                @else
                    @php
                        $slots = $this->getTimeSlots($timetable);
                    @endphp

                    <div class="tr-table-scroll">
                        <table class="tr-table">
                            <thead>
                                <tr>
                                    <th class="tr-time">TIME / PERIOD</th>

                                    @foreach ($days as $day)
                                        <th>{{ $day }}</th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($slots as $slot)
                                    <tr>
                                        <td class="tr-time">
                                            {{ $slot['starts_at'] }}
                                            <br>
                                            <span class="font-normal">to</span>
                                            <br>
                                            {{ $slot['ends_at'] }}
                                        </td>

                                        @foreach ($days as $dayNumber => $day)
                                            @php
                                                $entry = $slot['days'][$dayNumber] ?? null;
                                                $assignment = $entry?->teacherAssignment;
                                            @endphp

                                            <td class="tr-lesson">
                                                @if ($assignment)
                                                    <div class="tr-subject">
                                                        {{ $assignment->subject?->name ?? 'Subject' }}
                                                    </div>

                                                    <div class="tr-teacher">
                                                        {{ $assignment->teacherProfile?->user?->name ?? 'Teacher' }}
                                                    </div>

                                                    @if ($entry?->room)
                                                        <span class="tr-room">
                                                            Room: {{ $entry->room }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="tr-empty-cell">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="tr-card-footer">
                    Total Lessons: {{ $timetable->entries->count() }}
                </div>
            </section>

        @empty
            <div class="tr-empty-state">
                <h3 class="text-lg font-extrabold text-gray-800 dark:text-white">
                    No Timetables Found
                </h3>

                <p class="mt-2 text-sm text-gray-500">
                    Change the filters or create a timetable from Timetable Management.
                </p>
            </div>
        @endforelse

    </div>
</x-filament-panels::page>

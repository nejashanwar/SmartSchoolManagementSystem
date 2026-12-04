<?php

namespace App\Http\Controllers;

use App\Models\Timetable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TimetableReportController extends Controller
{
    public function downloadXlsx(Request $request): BinaryFileResponse
    {
        abort_unless(
            auth()->user()?->can('ViewAny:Timetable')
                || auth()->user()?->can('View:Timetable'),
            403
        );

        $filters = $request->validate([
            'academicYearId' => ['nullable', 'integer', 'exists:academic_years,id'],
            'termId' => ['nullable', 'integer', 'exists:terms,id'],
            'gradeId' => ['nullable', 'integer', 'exists:grades,id'],
            'sectionId' => ['nullable', 'integer', 'exists:sections,id'],
            'status' => ['nullable', Rule::in(['all', 'published', 'draft'])],
        ]);

        $timetables = Timetable::query()
            ->with([
                'academicYear',
                'term',
                'section.grade',
                'publisher',
                'entries.teacherAssignment.teacherProfile.user',
                'entries.teacherAssignment.subject',
            ])
            ->when($filters['academicYearId'] ?? null, fn (Builder $query, $id) =>
                $query->where('academic_year_id', $id)
            )
            ->when($filters['termId'] ?? null, fn (Builder $query, $id) =>
                $query->where('term_id', $id)
            )
            ->when($filters['gradeId'] ?? null, fn (Builder $query, $id) =>
                $query->whereHas('section', fn (Builder $sectionQuery) =>
                    $sectionQuery->where('grade_id', $id)
                )
            )
            ->when($filters['sectionId'] ?? null, fn (Builder $query, $id) =>
                $query->where('section_id', $id)
            )
            ->when(
                isset($filters['status']) && $filters['status'] !== 'all',
                fn (Builder $query) => $query->where('status', $filters['status'])
            )
            ->orderBy('academic_year_id')
            ->orderBy('term_id')
            ->orderBy('section_id')
            ->get();

        $path = tempnam(sys_get_temp_dir(), 'timetable-report-');

        if ($path === false) {
            throw new RuntimeException('Could not create timetable Excel report.');
        }

        $writer = new Writer();
        $opened = false;
        $keepFile = false;

        try {
            $writer->openToFile($path);
            $opened = true;

            $writer->addRow(Row::fromValues([
                'Academic Year',
                'Term',
                'Grade',
                'Section',
                'Status',
                'Day',
                'Start Time',
                'End Time',
                'Subject',
                'Teacher',
                'Room',
                'Published By',
                'Published At',
            ]));

            $days = [
                1 => 'Monday',
                2 => 'Tuesday',
                3 => 'Wednesday',
                4 => 'Thursday',
                5 => 'Friday',
                6 => 'Saturday',
            ];

            foreach ($timetables as $timetable) {
                foreach ($timetable->entries->sortBy([
                    ['weekday', 'asc'],
                    ['starts_at', 'asc'],
                ]) as $entry) {
                    $assignment = $entry->teacherAssignment;

                    $writer->addRow(Row::fromValues([
                        $timetable->academicYear?->name ?? '',
                        $timetable->term?->name ?? '',
                        $timetable->section?->grade?->name ?? '',
                        $timetable->section?->name ?? '',
                        ucfirst($timetable->status),
                        $days[(int) $entry->weekday] ?? 'Unknown',
                        substr((string) $entry->starts_at, 0, 5),
                        substr((string) $entry->ends_at, 0, 5),
                        $assignment?->subject?->name ?? '',
                        $assignment?->teacherProfile?->user?->name ?? '',
                        $entry->room ?? '',
                        $timetable->publisher?->name ?? '',
                        $timetable->published_at?->format('Y-m-d H:i') ?? '',
                    ]));
                }
            }

            $writer->close();
            $opened = false;

            $response = response()->download(
                $path,
                'timetable-report-' . now()->format('Y-m-d-His') . '.xlsx',
                [
                    'Content-Type' =>
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ]
            )->deleteFileAfterSend(true);

            $keepFile = true;

            return $response;
        } finally {
            if ($opened) {
                $writer->close();
            }

            if (! $keepFile && is_file($path)) {
                unlink($path);
            }
        }
    }
}

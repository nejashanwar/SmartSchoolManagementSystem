<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Section;
use App\Models\TeacherAssignment;
use App\Models\Term;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveTimetable
{
    public function handle(?Timetable $timetable, array $data): Timetable
    {
        /*
         * Normalize time values before validation.
         * Accept H:i, H:i:s and DateTime objects.
         * Store and compare times consistently as H:i.
         */
        foreach (($data['entries'] ?? []) as $index => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $data['entries'][$index]['starts_at'] = $this->normalizeTime(
                $entry['starts_at'] ?? null,
            );

            $data['entries'][$index]['ends_at'] = $this->normalizeTime(
                $entry['ends_at'] ?? null,
            );
        }

        $validated = Validator::make($data, [
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],
            'term_id' => [
                'required',
                'integer',
                'exists:terms,id',
            ],
            'section_id' => [
                'required',
                'integer',
                'exists:sections,id',
            ],

            'entries' => [
                'required',
                'array',
                'min:1',
            ],
            'entries.*.teacher_assignment_id' => [
                'required',
                'integer',
                'exists:teacher_assignments,id',
            ],
            'entries.*.weekday' => [
                'required',
                'integer',
                'between:1,6',
            ],
            'entries.*.starts_at' => [
                'required',
                'date_format:H:i',
            ],
            'entries.*.ends_at' => [
                'required',
                'date_format:H:i',
            ],
            'entries.*.room' => [
                'nullable',
                'string',
                'max:80',
            ],
        ])->validate();

        return DB::transaction(function () use ($timetable, $validated): Timetable {
            $year = AcademicYear::query()
                ->lockForUpdate()
                ->findOrFail($validated['academic_year_id']);

            $term = Term::query()
                ->lockForUpdate()
                ->findOrFail($validated['term_id']);

            $section = Section::query()
                ->lockForUpdate()
                ->findOrFail($validated['section_id']);

            if ((int) $term->academic_year_id !== (int) $year->id) {
                throw ValidationException::withMessages([
                    'term_id' => 'The selected semester does not belong to this academic year.',
                ]);
            }

            if ((int) $section->academic_year_id !== (int) $year->id) {
                throw ValidationException::withMessages([
                    'section_id' => 'The selected section does not belong to this academic year.',
                ]);
            }

            /*
             * Load and lock the existing timetable when editing.
             * Published timetables cannot be edited directly.
             */
            if ($timetable !== null) {
                $timetable = Timetable::query()
                    ->lockForUpdate()
                    ->findOrFail($timetable->id);

                if ($timetable->isPublished()) {
                    throw ValidationException::withMessages([
                        'timetable' => 'Unpublish this timetable before editing it.',
                    ]);
                }
            } else {
                $timetable = new Timetable();
            }

            $before = $timetable->exists
                ? $timetable->only([
                    'academic_year_id',
                    'term_id',
                    'section_id',
                    'status',
                ])
                : [];

            /*
             * One timetable per section and semester.
             */
            $duplicate = Timetable::query()
                ->where('term_id', $term->id)
                ->where('section_id', $section->id)
                ->when(
                    $timetable->exists,
                    fn ($query) => $query->whereKeyNot($timetable->id),
                )
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'section_id' => 'A timetable already exists for this section and semester.',
                ]);
            }

            /*
             * Load all selected teacher assignments.
             */
            $assignmentIds = collect($validated['entries'])
                ->pluck('teacher_assignment_id')
                ->unique()
                ->values();

            $assignments = TeacherAssignment::query()
                ->whereIn('id', $assignmentIds)
                ->get()
                ->keyBy('id');

            /*
             * Validate assignment ownership and lesson duration.
             */
            foreach ($validated['entries'] as $index => $entry) {
                $assignment = $assignments->get(
                    $entry['teacher_assignment_id'],
                );

                if (
                    $assignment === null
                    || (int) $assignment->section_id !== (int) $section->id
                    || (int) $assignment->term_id !== (int) $term->id
                ) {
                    throw ValidationException::withMessages([
                        "entries.{$index}.teacher_assignment_id"
                            => 'Choose a teacher assignment belonging to this section and semester.',
                    ]);
                }

                $startMinutes = $this->timeToMinutes($entry['starts_at']);
                $endMinutes = $this->timeToMinutes($entry['ends_at']);

                if ($endMinutes <= $startMinutes) {
                    throw ValidationException::withMessages([
                        "entries.{$index}.ends_at"
                            => 'The ending time must be later than the starting time.',
                    ]);
                }
            }

            /*
             * Prevent overlapping lessons in the same section
             * on the same weekday.
             */
            $entries = collect($validated['entries']);

            foreach ($entries as $index => $entry) {
                foreach ($entries->skip($index + 1) as $other) {
                    if ((int) $entry['weekday'] !== (int) $other['weekday']) {
                        continue;
                    }

                    $start = $this->timeToMinutes($entry['starts_at']);
                    $end = $this->timeToMinutes($entry['ends_at']);

                    $otherStart = $this->timeToMinutes($other['starts_at']);
                    $otherEnd = $this->timeToMinutes($other['ends_at']);

                    if ($start < $otherEnd && $end > $otherStart) {
                        throw ValidationException::withMessages([
                            "entries.{$index}.starts_at"
                                => 'This section already has another lesson during this time.',
                        ]);
                    }
                }
            }

            /*
             * Prevent the same teacher from teaching in two places
             * at overlapping times in the same semester.
             */
            foreach ($validated['entries'] as $index => $entry) {
                $assignment = $assignments->get(
                    $entry['teacher_assignment_id'],
                );

                $conflict = TimetableEntry::query()
                    ->where('weekday', $entry['weekday'])
                    ->where('starts_at', '<', $entry['ends_at'])
                    ->where('ends_at', '>', $entry['starts_at'])
                    ->whereHas(
                        'teacherAssignment',
                        function ($query) use ($assignment, $term): void {
                            $query
                                ->where(
                                    'teacher_profile_id',
                                    $assignment->teacher_profile_id,
                                )
                                ->where('term_id', $term->id);
                        },
                    )
                    ->whereHas(
                        'timetable',
                        function ($query) use ($timetable): void {
                            $query->whereKeyNot($timetable->id);
                        },
                    )
                    ->exists();

                if ($conflict) {
                    throw ValidationException::withMessages([
                        "entries.{$index}.teacher_assignment_id"
                            => 'This teacher already has another lesson during this time.',
                    ]);
                }
            }

            /*
             * Save the timetable as a draft.
             */
            $timetable->fill([
                'academic_year_id' => $year->id,
                'term_id' => $term->id,
                'section_id' => $section->id,
            ]);

            $timetable->status = Timetable::STATUS_DRAFT;
            $timetable->published_at = null;
            $timetable->published_by = null;
            $timetable->created_by ??= auth()->id();

            $timetable->save();

            /*
             * Replace old draft entries with the submitted entries.
             */
            $timetable->entries()->delete();

            foreach ($validated['entries'] as $index => $entry) {
                $timetable->entries()->create([
                    'teacher_assignment_id' => $entry['teacher_assignment_id'],
                    'weekday' => $entry['weekday'],
                    'starts_at' => $entry['starts_at'],
                    'ends_at' => $entry['ends_at'],
                    'room' => $entry['room'] ?? null,
                    'sort_order' => $index,
                ]);
            }

            /*
             * Record audit event.
             */
            AuditEvent::record(
                $timetable->wasRecentlyCreated
                    ? 'timetable.created'
                    : 'timetable.updated',
                $timetable,
                [
                    'before' => $before,
                    'academic_year_id' => $year->id,
                    'term_id' => $term->id,
                    'section_id' => $section->id,
                    'entries_count' => count($validated['entries']),
                ],
            );

            return $timetable->load([
                'academicYear',
                'term',
                'section',
                'entries.teacherAssignment.teacherProfile.user',
                'entries.teacherAssignment.subject',
            ]);
        });
    }

    /**
     * Convert supported time values to H:i.
     */
    private function normalizeTime(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i');
        }

        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        if (preg_match(
            '/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/',
            $value,
            $matches,
        )) {
            return $matches[1] . ':' . $matches[2];
        }

        return $value;
    }

    /**
     * Convert H:i to minutes after midnight for reliable comparison.
     */
    private function timeToMinutes(string $time): int
    {
        [$hours, $minutes] = array_map(
            'intval',
            explode(':', $time),
        );

        return ($hours * 60) + $minutes;
    }
}

<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishTimetable
{
    public function publish(Timetable $timetable): Timetable
    {
        return DB::transaction(function () use ($timetable): Timetable {
            $locked = Timetable::query()
                ->lockForUpdate()
                ->findOrFail($timetable->id);

            if ($locked->isPublished()) {
                throw ValidationException::withMessages([
                    'timetable' => 'This timetable is already published.',
                ]);
            }

            $entries = $locked->entries()
                ->with('teacherAssignment')
                ->lockForUpdate()
                ->get();

            if ($entries->isEmpty()) {
                throw ValidationException::withMessages([
                    'timetable' => 'Add at least one lesson before publishing the timetable.',
                ]);
            }

            foreach ($entries as $entry) {
                $assignment = $entry->teacherAssignment;

                if (
                    $assignment === null
                    || (int) $assignment->section_id !== (int) $locked->section_id
                    || (int) $assignment->term_id !== (int) $locked->term_id
                ) {
                    throw ValidationException::withMessages([
                        'timetable' => 'A lesson has an invalid teacher assignment for this section or semester.',
                    ]);
                }

                if (
                    $entry->weekday < 1
                    || $entry->weekday > 6
                    || $entry->starts_at >= $entry->ends_at
                ) {
                    throw ValidationException::withMessages([
                        'timetable' => 'A lesson has an invalid weekday or time range.',
                    ]);
                }
            }

            // Check overlapping lessons for the same section.
            foreach ($entries as $index => $entry) {
                foreach ($entries->skip($index + 1) as $other) {
                    if (
                        $entry->weekday === $other->weekday
                        && $entry->starts_at < $other->ends_at
                        && $entry->ends_at > $other->starts_at
                    ) {
                        throw ValidationException::withMessages([
                            'timetable' => 'The section has overlapping lessons. Resolve the conflicts before publishing.',
                        ]);
                    }
                }
            }

            // Check that no teacher is assigned to another section
            // at an overlapping time in the same semester.
            foreach ($entries as $entry) {
                $teacherId = $entry->teacherAssignment->teacher_profile_id;

                $conflict = TimetableEntry::query()
                    ->where('timetable_entries.weekday', $entry->weekday)
                    ->where('timetable_entries.starts_at', '<', $entry->ends_at)
                    ->where('timetable_entries.ends_at', '>', $entry->starts_at)
                    ->whereHas('teacherAssignment', function ($query) use ($teacherId, $locked): void {
                        $query
                            ->where('teacher_profile_id', $teacherId)
                            ->where('term_id', $locked->term_id);
                    })
                    ->whereHas('timetable', function ($query) use ($locked): void {
                        $query
                            ->where('id', '!=', $locked->id)
                            ->where('status', Timetable::STATUS_PUBLISHED);
                    })
                    ->exists();

                if ($conflict) {
                    throw ValidationException::withMessages([
                        'timetable' => 'A teacher has an overlapping lesson in another published timetable. Resolve the conflict before publishing.',
                    ]);
                }
            }

            $locked->update([
                'status' => Timetable::STATUS_PUBLISHED,
                'published_at' => now(),
                'published_by' => auth()->id(),
            ]);

            AuditEvent::record('timetable.published', $locked, [
                'academic_year_id' => $locked->academic_year_id,
                'term_id' => $locked->term_id,
                'section_id' => $locked->section_id,
                'entries_count' => $entries->count(),
            ]);

            return $locked->load([
                'academicYear',
                'term',
                'section',
                'publisher',
                'entries.teacherAssignment.teacherProfile.user',
                'entries.teacherAssignment.subject',
            ]);
        });
    }

    public function unpublish(Timetable $timetable): Timetable
    {
        return DB::transaction(function () use ($timetable): Timetable {
            $locked = Timetable::query()
                ->lockForUpdate()
                ->findOrFail($timetable->id);

            if (! $locked->isPublished()) {
                throw ValidationException::withMessages([
                    'timetable' => 'This timetable is not currently published.',
                ]);
            }

            $locked->update([
                'status' => Timetable::STATUS_DRAFT,
                'published_at' => null,
                'published_by' => null,
            ]);

            AuditEvent::record('timetable.unpublished', $locked, [
                'academic_year_id' => $locked->academic_year_id,
                'term_id' => $locked->term_id,
                'section_id' => $locked->section_id,
            ]);

            return $locked->load([
                'academicYear',
                'term',
                'section',
                'entries.teacherAssignment.teacherProfile.user',
                'entries.teacherAssignment.subject',
            ]);
        });
    }
}

<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Students\StudentResource;
use App\Models\AuditEvent;
use App\Models\Section;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $sectionId = $data['section_id'] ?? null;

            if ($sectionId !== null) {
                $section = Section::query()
                    ->whereKey($sectionId)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $section
                    || (int) $section->grade_id !== (int) $record->grade_id
                    || (int) $section->academic_year_id !== (int) $record->academic_year_id
                ) {
                    throw ValidationException::withMessages([
                        'section_id' => 'The selected section does not match this student’s grade and academic year.',
                    ]);
                }

                // Keep an existing assignment editable even if the section
                // has subsequently been deactivated.
                $sameSection = (int) $record->section_id === (int) $section->getKey();

                if (! $section->is_active && ! $sameSection) {
                    throw ValidationException::withMessages([
                        'section_id' => 'You cannot assign a student to an inactive section.',
                    ]);
                }

                $studentCount = $section->students()
                    ->where('students.id', '!=', $record->getKey())
                    ->count();

                if (
                    $section->capacity !== null
                    && $studentCount >= $section->capacity
                ) {
                    throw ValidationException::withMessages([
                        'section_id' => 'This section is full. Please select another section.',
                    ]);
                }
            }

            $record->update($data);

            return $record;
        });
    }

    protected function afterSave(): void
    {
        AuditEvent::record(
            'student.section_assigned',
            $this->record,
            ['section_id' => $this->record->section_id]
        );
    }
}

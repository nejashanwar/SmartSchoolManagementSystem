<?php

namespace App\Filament\Resources\TeacherAssignments\Pages;

use App\Filament\Resources\TeacherAssignments\TeacherAssignmentResource;
use App\Models\AuditEvent;
use App\Models\TeacherAssignment;
use App\Services\SyncExamSubjectsFromAssignments;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateTeacherAssignment extends CreateRecord
{
    protected static string $resource = TeacherAssignmentResource::class;

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (TeacherAssignment::query()
            ->where('section_id', $data['section_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('term_id', $data['term_id'])
            ->exists()) {
            throw ValidationException::withMessages([
                'data.subject_id' => 'This subject already has a teacher assignment for the selected section and semester.',
            ]);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        AuditEvent::record('teacher.assignment_created', $this->record, [
            'teacher_profile_id' => $this->record->teacher_profile_id,
            'section_id' => $this->record->section_id,
            'term_id' => $this->record->term_id,
            'subject_id' => $this->record->subject_id,
        ]);

        app(SyncExamSubjectsFromAssignments::class)->forAssignment($this->record);
    }
}

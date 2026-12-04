<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Models\Section;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('section_id')
                ->label('Section')
                ->placeholder('Not assigned')
                ->options(fn ($record): array => $record
                    ? Section::query()
                        ->withCount('students')
                        ->where('grade_id', $record->grade_id)
                        ->where('academic_year_id', $record->academic_year_id)
                        ->orderBy('name')
                        ->get()
                        ->filter(fn (Section $section): bool =>
                            (int) $section->getKey() === (int) $record->section_id
                            || (
                                $section->is_active
                                && (
                                    $section->capacity === null
                                    || $section->students_count < $section->capacity
                                )
                            )
                        )
                        ->mapWithKeys(fn (Section $section): array => [
                            $section->id => $section->name
                                .' ('.$section->students_count.'/'.($section->capacity ?? 'Unlimited').')',
                        ])
                        ->all()
                    : [])
                ->rules(fn ($record): array => $record ? [
                    Rule::exists('sections', 'id')
                        ->where('grade_id', $record->grade_id)
                        ->where('academic_year_id', $record->academic_year_id),
                ] : [])
                ->searchable()
                ->preload()
                ->nullable(),
        ]);
    }
}

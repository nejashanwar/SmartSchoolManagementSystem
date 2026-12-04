<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Term;
use App\Models\Timetable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;
use BackedEnum;

class TimetableReport extends Page
{//
    protected string $view = 'filament.pages.timetable-report';

    protected static ?string $slug = 'timetable-report';

    protected static string|UnitEnum|null $navigationGroup = 'Timetable Management';
//
//protected static string|UnitEnum|null $navigationGroup = 'Timetable Management';

protected static ?string $navigationLabel = 'Timetable Report';

protected static ?int $navigationSort = 2;

protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

   // protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public ?int $academicYearId = null;

    public ?int $termId = null;

    public ?int $gradeId = null;

    public ?int $sectionId = null;

    public string $status = 'all';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:Timetable')
            || auth()->user()?->can('View:Timetable');
    }
public function clearFilters(): void
{
    $this->academicYearId = null;
    $this->termId = null;
    $this->gradeId = null;
    $this->sectionId = null;
    $this->status = 'all';
}
    public function updatedAcademicYearId(): void
    {
        $this->termId = null;
        $this->sectionId = null;
    }

    public function updatedGradeId(): void
    {
        $this->sectionId = null;
    }

    public function getAcademicYearOptions(): array
    {
        return AcademicYear::query()
            ->orderByDesc('starts_on')
            ->pluck('name', 'id')
            ->all();
    }

    public function getTermOptions(): array
    {
        if (! $this->academicYearId) {
            return [];
        }

        return Term::query()
            ->where('academic_year_id', $this->academicYearId)
            ->orderBy('sort_order')
            ->pluck('name', 'id')
            ->all();
    }

    public function getGradeOptions(): array
    {
        return Grade::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name', 'id')
            ->all();
    }

    public function getSectionOptions(): array
    {
        if (! $this->academicYearId || ! $this->gradeId) {
            return [];
        }

        return Section::query()
            ->where('academic_year_id', $this->academicYearId)
            ->where('grade_id', $this->gradeId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function getTimetables(): Collection
    {
        return Timetable::query()
            ->with([
                'academicYear',
                'term',
                'section.grade',
                'publisher',
                'entries.teacherAssignment.teacherProfile.user',
                'entries.teacherAssignment.subject',
            ])
            ->when($this->academicYearId, fn ($query) =>
                $query->where('academic_year_id', $this->academicYearId)
            )
            ->when($this->termId, fn ($query) =>
                $query->where('term_id', $this->termId)
            )
            ->when($this->gradeId, fn ($query) =>
                $query->whereHas('section', fn ($sectionQuery) =>
                    $sectionQuery->where('grade_id', $this->gradeId)
                )
            )
            ->when($this->sectionId, fn ($query) =>
                $query->where('section_id', $this->sectionId)
            )
            ->when($this->status !== 'all', fn ($query) =>
                $query->where('status', $this->status)
            )
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }
    protected function getViewData(): array
{
    return [
        'timetables' => $this->getTimetables(),
        'days' => [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
        ],
    ];
}

    public function getTimeSlots(Timetable $timetable): array
    {
        $slots = [];

        foreach ($timetable->entries as $entry) {
            $start = substr((string) $entry->starts_at, 0, 5);
            $end = substr((string) $entry->ends_at, 0, 5);
            $key = $start . '|' . $end;

            if (! isset($slots[$key])) {
                $slots[$key] = [
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'days' => [],
                ];
            }

            $slots[$key]['days'][(int) $entry->weekday] = $entry;
        }

        uasort($slots, fn ($a, $b) =>
            strcmp($a['starts_at'], $b['starts_at'])
        );

        return array_values($slots);
    }
}

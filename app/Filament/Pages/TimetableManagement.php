<?php
namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Grade;
use App\Models\Section;
use App\Models\TeacherAssignment;
use App\Models\Term;
use App\Models\Timetable;
use App\Services\PublishTimetable;
use App\Services\SaveTimetable;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class TimetableManagement extends Page
{
    protected string $view = 'filament.pages.timetable-management';

    protected static ?string $slug = 'timetable-management';

    protected static string|UnitEnum|null $navigationGroup = 'Timetable Management';

    protected static ?string $navigationLabel = 'Timetable Management';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public ?array $data = [];

    public ?int $editingTimetableId = null;

    private const DAYS = [
        1 => 'monday_assignment_id',
        2 => 'tuesday_assignment_id',
        3 => 'wednesday_assignment_id',
        4 => 'thursday_assignment_id',
        5 => 'friday_assignment_id',
        6 => 'saturday_assignment_id',
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:Timetable') ?? false;
    }

    private function defaultPeriods(): array
    {
        return [[
            'starts_at' => '08:00',
            'ends_at' => '09:00',
        ]];
    }

    public function mount(): void
    {
        $this->form->fill([
            'periods' => $this->defaultPeriods(),
        ]);
    }

    private function assignmentSelect(string $name, string $label): Select
    {
        return Select::make($name)
            ->label($label)
            ->placeholder('Select subject & teacher')
            ->options(function (Get $get): array {
                $sectionId = $get('../../section_id');
                $termId = $get('../../term_id');

                if (! $sectionId || ! $termId) {
                    return [];
                }

                return TeacherAssignment::query()
                    ->with(['teacherProfile.user', 'subject'])
                    ->where('section_id', $sectionId)
                    ->where('term_id', $termId)
                    ->get()
                    ->mapWithKeys(fn (TeacherAssignment $assignment): array => [
                        $assignment->id =>
                            ($assignment->subject?->name ?? 'Subject')
                            . ' — '
                            . ($assignment->teacherProfile?->user?->name ?? 'Teacher'),
                    ])
                    ->all();
            })
            ->searchable()
            ->preload();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_year_id')
                    ->label('Academic Year')
                    ->placeholder('Choose academic year')
                    ->options(fn (): array => AcademicYear::query()
                        ->orderByDesc('starts_on')
                        ->pluck('name', 'id')
                        ->all())
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('term_id', null);
                        $set('grade_id', null);
                        $set('section_id', null);
                        $set('periods', $this->defaultPeriods());
                    }),

                Select::make('term_id')
                    ->label('Semester / Term')
                    ->placeholder('Choose semester')
                    ->options(fn (Get $get): array => $get('academic_year_id')
                        ? Term::query()
                            ->where('academic_year_id', $get('academic_year_id'))
                            ->orderBy('sort_order')
                            ->pluck('name', 'id')
                            ->all()
                        : [])
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('periods', $this->defaultPeriods());
                    }),

                Select::make('grade_id')
                    ->label('Grade')
                    ->placeholder('Choose grade')
                    ->options(fn (): array => Grade::query()
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->pluck('name', 'id')
                        ->all())
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('section_id', null);
                        $set('periods', $this->defaultPeriods());
                    }),

                Select::make('section_id')
                    ->label('Section')
                    ->placeholder('Choose section')
                    ->options(fn (Get $get): array => (
                        $get('academic_year_id') && $get('grade_id')
                    )
                        ? Section::query()
                            ->where('academic_year_id', $get('academic_year_id'))
                            ->where('grade_id', $get('grade_id'))
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()
                        : [])
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('periods', $this->defaultPeriods());
                    }),

                Repeater::make('periods')
                    ->label('Weekly Timetable')
                    ->helperText('Each row represents one lesson period. Set its start and end time, then choose the subject and teacher for each day. Use the reorder buttons to arrange periods in the correct time order.')
                    ->schema([
                        TimePicker::make('starts_at')
                            ->label('Start Time')
                            ->format('H:i')
                            ->displayFormat('H:i')
                            ->seconds(false)
                            ->required()
                            ->live(onBlur: true),

                        TimePicker::make('ends_at')
                            ->label('End Time')
                            ->format('H:i')
                            ->displayFormat('H:i')
                            ->seconds(false)
                            ->required()
                            ->live(onBlur: true)
                            ->rules(fn (Get $get): array => [
                                function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    $start = substr((string) $get('starts_at'), 0, 5);
                                    $end = substr((string) $value, 0, 5);

                                    if (
                                        preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start)
                                        && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end)
                                        && $end <= $start
                                    ) {
                                        $fail('End Time must be later than Start Time. Please correct this time.');
                                    }
                                },
                            ]),

                        $this->assignmentSelect('monday_assignment_id', 'Monday'),
                        $this->assignmentSelect('tuesday_assignment_id', 'Tuesday'),
                        $this->assignmentSelect('wednesday_assignment_id', 'Wednesday'),
                        $this->assignmentSelect('thursday_assignment_id', 'Thursday'),
                        $this->assignmentSelect('friday_assignment_id', 'Friday'),
                        $this->assignmentSelect('saturday_assignment_id', 'Saturday'),
                    ])
                    ->table([
                        TableColumn::make('Start Time')
                            ->width('9rem')
                            ->markAsRequired(),

                        TableColumn::make('End Time')
                            ->width('9rem')
                            ->markAsRequired(),

                        TableColumn::make('Monday')
                            ->width('18rem'),

                        TableColumn::make('Tuesday')
                            ->width('18rem'),

                        TableColumn::make('Wednesday')
                            ->width('18rem'),

                        TableColumn::make('Thursday')
                            ->width('18rem'),

                        TableColumn::make('Friday')
                            ->width('18rem'),

                        TableColumn::make('Saturday')
                            ->width('18rem'),
                    ])
                    ->addActionLabel('Add another time period')
                    ->reorderableWithButtons()
                    ->minItems(1)
                    ->columnSpanFull(),
            ])
            ->columns(4)
            ->statePath('data');
    }

    private function convertPeriodsToEntries(array $periods): array
    {
        $entries = [];

        foreach ($periods as $period) {
            foreach (self::DAYS as $weekday => $field) {
                $assignmentId = $period[$field] ?? null;

                if (! $assignmentId) {
                    continue;
                }

                $entries[] = [
                    'teacher_assignment_id' => $assignmentId,
                    'weekday' => $weekday,
                    'starts_at' => $period['starts_at'] ?? null,
                    'ends_at' => $period['ends_at'] ?? null,
                    'room' => null,
                ];
            }
        }

        return $entries;
    }

    public function save(): void
    {
        $permission = $this->editingTimetableId
            ? 'Update:Timetable'
            : 'Create:Timetable';

        abort_unless(auth()->user()?->can($permission), 403);

        $state = $this->form->getState();

        $state['entries'] = $this->convertPeriodsToEntries(
            $state['periods'] ?? [],
        );

        unset($state['periods'], $state['grade_id']);

        $timetable = $this->editingTimetableId
            ? Timetable::query()->findOrFail($this->editingTimetableId)
            : null;

        try {
            app(SaveTimetable::class)->handle($timetable, $state);

            $this->editingTimetableId = null;

            $this->form->fill([
                'periods' => $this->defaultPeriods(),
            ]);

            Notification::make()
                ->success()
                ->title('Timetable draft saved successfully')
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('Timetable could not be saved')
                ->body(collect($exception->errors())->flatten()->first())
                ->send();

            throw $exception;
        }
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->can('Update:Timetable'), 403);

        $timetable = Timetable::query()
            ->with(['entries', 'section'])
            ->findOrFail($id);

        abort_if(
            $timetable->isPublished(),
            403,
            'Unpublish the timetable before editing.',
        );

        $periods = [];

        foreach ($timetable->entries as $entry) {
            $start = substr((string) $entry->starts_at, 0, 5);
            $end = substr((string) $entry->ends_at, 0, 5);
            $key = $start . '|' . $end;

            if (! isset($periods[$key])) {
                $periods[$key] = [
                    'starts_at' => $start,
                    'ends_at' => $end,
                    ...array_fill_keys(array_values(self::DAYS), null),
                ];
            }

            $field = self::DAYS[$entry->weekday] ?? null;

            if ($field) {
                $periods[$key][$field] = $entry->teacher_assignment_id;
            }
        }

        $this->editingTimetableId = $timetable->id;

        $this->form->fill([
            'academic_year_id' => $timetable->academic_year_id,
            'term_id' => $timetable->term_id,
            'grade_id' => $timetable->section?->grade_id,
            'section_id' => $timetable->section_id,
            'periods' => array_values($periods) ?: $this->defaultPeriods(),
        ]);
    }

    public function cancelEdit(): void
    {
        $this->editingTimetableId = null;

        $this->form->fill([
            'periods' => $this->defaultPeriods(),
        ]);
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()?->can('Delete:Timetable'), 403);

        $timetable = Timetable::query()->findOrFail($id);

        abort_if(
            $timetable->isPublished(),
            403,
            'Unpublish before deleting.',
        );

        DB::transaction(function () use ($timetable): void {
            AuditEvent::record('timetable.deleted', $timetable, [
                'before' => $timetable->only([
                    'academic_year_id',
                    'term_id',
                    'section_id',
                    'status',
                ]),
            ]);

            $timetable->delete();
        });

        if ($this->editingTimetableId === $id) {
            $this->cancelEdit();
        }

        Notification::make()
            ->success()
            ->title('Timetable deleted')
            ->send();
    }

    public function publish(int $id): void
    {
        abort_unless(auth()->user()?->can('Publish:Timetable'), 403);

        try {
            app(PublishTimetable::class)->publish(
                Timetable::query()->findOrFail($id),
            );

            Notification::make()
                ->success()
                ->title('Timetable published')
                ->body('The published timetable is now available in the relevant portals.')
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('Timetable could not be published')
                ->body(collect($exception->errors())->flatten()->first())
                ->send();
        }
    }

    public function unpublish(int $id): void
    {
        abort_unless(auth()->user()?->can('Publish:Timetable'), 403);

        try {
            app(PublishTimetable::class)->unpublish(
                Timetable::query()->findOrFail($id),
            );

            Notification::make()
                ->success()
                ->title('Timetable unpublished')
                ->body('It is now a draft and can be edited.')
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('Could not unpublish timetable')
                ->body(collect($exception->errors())->flatten()->first())
                ->send();
        }
    }

    public function getTimetables(): \Illuminate\Database\Eloquent\Collection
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
            ->withCount('entries')
            ->latest()
            ->get();
    }
}

<?php

namespace App\Livewire\Hrm;

use App\Models\HrmApplication;
use App\Models\HrmApplicationDocument;
use App\Models\HrmVacancy;
use App\Services\HrmAuditService;
use App\Services\HrmRecruitmentService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ApplicationsTab extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $vacancyFilter = '';

    public string $applicationDateFrom = '';

    public string $applicationDateTo = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public ?int $documentApplicationId = null;

    public string $documentTitle = '';

    public string $documentType = 'cv';

    public $documentFile = null;

    public ?array $temporaryCredentials = null;

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmApplication::class);
        $this->resetForm();
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search',
            'statusFilter',
            'vacancyFilter',
            'applicationDateFrom',
            'applicationDateTo',
        ], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'vacancyFilter',
            'applicationDateFrom',
            'applicationDateTo',
        ]);

        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmApplication::class);
        $this->editingId = null;
        $this->temporaryCredentials = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeTab();
        $application = HrmApplication::query()->findOrFail($id);
        Gate::authorize('update', $application);
        $this->editingId = $id;
        $this->data = $application->only([
            'vacancy_id', 'applicant_name', 'phone', 'email', 'qualification', 'experience_years',
            'experience_details', 'application_date', 'notes',
        ]);
        $this->data['application_date'] = $application->application_date?->toDateString();
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $application = $this->editingId ? HrmApplication::query()->findOrFail($this->editingId) : null;
        Gate::authorize($application ? 'update' : 'create', $application ?? HrmApplication::class);
        // Optional numeric input must be NULL when left empty.
        if (! array_key_exists('experience_years', $this->data)
            || $this->data['experience_years'] === '') {
            $this->data['experience_years'] = null;
        }

        $teachingPosition = filled($this->data['vacancy_id'] ?? null)
            && HrmVacancy::query()->whereKey($this->data['vacancy_id'])->whereHas('position', fn ($query) => $query->where('is_teaching_position', true))->exists();
        $validated = $this->validate([
            'data.vacancy_id' => ['required', 'integer', 'exists:hr_vacancies,id'],
            'data.applicant_name' => ['required', 'string', 'max:240'],
            'data.phone' => ['nullable', 'string', 'max:40'],
            'data.email' => [$teachingPosition ? 'required' : 'nullable', 'email', 'max:255'],
            'data.qualification' => ['nullable', 'string', 'max:5000'],
            'data.experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'data.experience_details' => ['nullable', 'string', 'max:5000'],
            'data.application_date' => ['required', 'date', 'before_or_equal:today'],
            'data.notes' => ['nullable', 'string', 'max:5000'],
        ])['data'];
        $saved = app(HrmRecruitmentService::class)->saveApplication($validated, $application);
        $this->editingId = $saved->getKey();
        $this->formOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Application saved as draft'))->success()->send();
    }

    public function changeStatus(int $id, string $target): void
    {
        $this->authorizeTab();
        $application = HrmApplication::query()->findOrFail($id);
        $result = app(HrmRecruitmentService::class)->transitionApplication($application, $target);
        $this->temporaryCredentials = $result['temporary_credentials'];
        Notification::make()->title($target === 'selected' ? __('Applicant selected and employee onboarding started') : __('Application status updated'))->success()->send();
    }

    public function dismissCredentials(): void
    {
        $this->temporaryCredentials = null;
    }

    public function beginDocumentUpload(int $id): void
    {
        $this->authorizeTab();
        Gate::authorize('upload', HrmApplicationDocument::class);
        HrmApplication::query()->findOrFail($id);
        $this->documentApplicationId = $id;
        $this->documentTitle = '';
        $this->documentType = 'cv';
        $this->documentFile = null;
    }

    public function uploadDocument(): void
    {
        $this->authorizeTab();
        Gate::authorize('upload', HrmApplicationDocument::class);
        $validated = $this->validate([
            'documentApplicationId' => ['required', 'integer', 'exists:hr_applications,id'],
            'documentTitle' => ['required', 'string', 'max:180'],
            'documentType' => ['required', Rule::in(['cv', 'identity', 'education_certificate', 'experience_letter', 'other'])],
            'documentFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);
        $application = HrmApplication::query()->findOrFail($validated['documentApplicationId']);
        $extension = strtolower($this->documentFile->getClientOriginalExtension() ?: $this->documentFile->extension());
        $path = $this->documentFile->storeAs('hrm/applications/'.$application->application_number, Str::uuid().'.'.$extension, 'local');
        try {
            $document = $application->documents()->create([
                'document_type' => $validated['documentType'], 'title' => trim($validated['documentTitle']),
                'file_path' => $path, 'uploaded_by' => auth()->id(),
            ]);
            app(HrmAuditService::class)->record('application_document.uploaded', $document, [], [
                'application_id' => $application->getKey(), 'document_type' => $document->document_type,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        $this->documentApplicationId = null;
        $this->documentFile = null;
        $this->documentTitle = '';
        Notification::make()->title(__('Application document uploaded'))->success()->send();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmApplication::class);
        app(HrmRecruitmentService::class)->syncVacancyStatuses();
        $applications = HrmApplication::query()->with(['vacancy', 'hiredEmployee'])->withCount('documents')
            ->when(trim($this->search) !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('application_number', 'like', '%'.trim($this->search).'%')
                ->orWhere('applicant_name', 'like', '%'.trim($this->search).'%')))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->vacancyFilter !== '', fn ($query) => $query->where('vacancy_id', $this->vacancyFilter))
            ->when($this->applicationDateFrom !== '', fn ($query) => $query->whereDate('application_date', '>=', $this->applicationDateFrom))
            ->when($this->applicationDateTo !== '', fn ($query) => $query->whereDate('application_date', '<=', $this->applicationDateTo))
            ->latest()->paginate(10);

        // Keep the application form restricted to currently open vacancies.
        $vacancies = HrmVacancy::query()
            ->where('status', 'open')
            ->whereDate('opens_on', '<=', today())
            ->whereDate('closes_on', '>=', today())
            ->orderBy('title')
            ->get();

        // The filter must also allow searching applications linked to closed vacancies.
        $filterVacancies = HrmVacancy::query()
            ->orderBy('title')
            ->get(['id', 'vacancy_number', 'title']);

        return view('livewire.hrm.applications-tab', compact('applications', 'vacancies', 'filterVacancies'));
    }

    private function resetForm(): void
    {
        $this->data = ['vacancy_id' => '', 'applicant_name' => '', 'phone' => '', 'email' => '', 'qualification' => '',
            'experience_years' => '', 'experience_details' => '', 'application_date' => today()->toDateString(), 'notes' => ''];
        $this->resetValidation();
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:RecruitmentAndContractsTab.Applications') ?? false, 403);
    }
}

<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmEmployeeDocument;
use App\Services\HrmAuditService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class EmployeeDocumentsTab extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $documentTypeFilter = '';

    public string $expiryFilter = '';

    public bool $formOpen = false;

    public array $data = [];

    public $uploadFile = null;

    private const DOCUMENT_TYPES = [
        'identity', 'education_certificate', 'cv', 'employment_contract', 'appointment_letter',
        'training_certificate', 'medical_supporting', 'disciplinary', 'promotion_letter',
        'transfer_letter', 'separation', 'other',
    ];

    public function updated(string $property): void
    {
        if (in_array($property, [
            'search', 'statusFilter', 'documentTypeFilter', 'expiryFilter',
        ], true)) {
            $this->resetPage();
        }
    }

    public function mount(): void
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmEmployeeDocument::class);
        $this->resetForm();
    }

    public function create(): void
    {
        $this->authorizeTab();
        $this->authorize('create', HrmEmployeeDocument::class);
        $this->resetForm();
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $this->authorize('create', HrmEmployeeDocument::class);

        if (($this->data['document_type'] ?? null) === 'disciplinary') {
            abort_unless(auth()->user()?->can('Upload:DisciplinaryDocument') ?? false, 403);
        }

        $validated = $this->validate([
            'data.employee_id' => ['required', 'integer', 'exists:hr_employees,id'],
            'data.document_type' => ['required', Rule::in(self::DOCUMENT_TYPES)],
            'data.title' => ['required', 'string', 'max:180'],
            'data.issue_date' => ['nullable', 'date'],
            'data.expiry_date' => ['nullable', 'date', 'after_or_equal:data.issue_date'],
            'data.notes' => ['nullable', 'string', 'max:4000'],
            'data.previous_document_id' => [
                'nullable',
                Rule::exists('hr_employee_documents', 'id')->where('employee_id', $this->data['employee_id'] ?? 0),
            ],
            'uploadFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ])['data'];

        $employee = HrmEmployee::query()->findOrFail($validated['employee_id']);
        $previous = filled($validated['previous_document_id'] ?? null)
            ? HrmEmployeeDocument::query()->findOrFail($validated['previous_document_id'])
            : null;

        if ($previous && $previous->document_type !== $validated['document_type']) {
            $this->addError('data.previous_document_id', __('A replacement must use the same document type.'));

            return;
        }

        if ($previous && $previous->newerVersions()->exists()) {
            $this->addError('data.previous_document_id', __('Choose the latest document version to replace.'));

            return;
        }

        $directory = 'hrm/employee-documents/'.$employee->employee_number;
        $extension = strtolower($this->uploadFile->getClientOriginalExtension() ?: $this->uploadFile->extension());
        $path = $this->uploadFile->storeAs($directory, Str::uuid().'.'.$extension, 'local');

        try {
            DB::transaction(function () use ($validated, $employee, $previous, $path): void {
                $document = HrmEmployeeDocument::query()->create([
                    'employee_id' => $employee->getKey(),
                    'document_group_id' => $previous?->document_group_id ?? (string) Str::uuid(),
                    'document_type' => $validated['document_type'],
                    'title' => trim($validated['title']),
                    'file_path' => $path,
                    'issue_date' => $validated['issue_date'] ?? null,
                    'expiry_date' => $validated['expiry_date'] ?? null,
                    'uploaded_by' => auth()->id(),
                    'verification_status' => 'pending',
                    'notes' => $validated['notes'] ?? null,
                    'version_number' => $previous ? $previous->version_number + 1 : 1,
                    'previous_document_id' => $previous?->getKey(),
                ]);

                app(HrmAuditService::class)->record('employee_document.uploaded', $document, [], [
                    'employee_id' => $employee->getKey(),
                    'document_type' => $document->document_type,
                    'version_number' => $document->version_number,
                    'previous_document_id' => $document->previous_document_id,
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        $this->resetForm();
        $this->formOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Employee document uploaded'))->success()->send();
    }

    public function verify(int $documentId, string $decision): void
    {
        $this->authorizeTab();
        $document = HrmEmployeeDocument::query()->findOrFail($documentId);
        $this->authorize('verify', $document);

        if (! in_array($decision, ['verified', 'rejected'], true)) {
            abort(422);
        }

        $before = $document->only(['verification_status', 'verified_by', 'verified_at']);
        $document->forceFill([
            'verification_status' => $decision,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ])->save();

        app(HrmAuditService::class)->record('employee_document.'.$decision, $document, $before, [
            'verification_status' => $document->verification_status,
            'verified_by' => $document->verified_by,
            'verified_at' => $document->verified_at?->toIso8601String(),
        ]);

        Notification::make()->title($decision === 'verified' ? __('Document verified') : __('Document rejected'))->success()->send();
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search', 'statusFilter', 'documentTypeFilter', 'expiryFilter',
        ]);
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmEmployeeDocument::class);
        $documents = HrmEmployeeDocument::query()
            ->with(['employee', 'uploader', 'verifier', 'previousVersion'])
            ->when(! auth()->user()?->can('View:DisciplinaryCase'), fn ($query) => $query->where('document_type', '!=', 'disciplinary'))
            ->when(trim($this->search) !== '', function ($query): void {
                $term = trim($this->search);
                $query->where(function ($nested) use ($term): void {
                    $nested->where('title', 'like', "%{$term}%")
                        ->orWhereHas('employee', fn ($employee) => $employee
                            ->where('employee_number', 'like', "%{$term}%")
                            ->orWhere('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%"));
                });
            })
            ->when($this->statusFilter !== '', fn ($query) => $query->where('verification_status', $this->statusFilter))
            ->when(
                $this->documentTypeFilter !== ''
                    && ($this->documentTypeFilter !== 'disciplinary' || auth()->user()?->can('View:DisciplinaryCase')),
                fn ($query) => $query->where('document_type', $this->documentTypeFilter)
            )
            ->when($this->expiryFilter === 'expired', fn ($query) => $query->whereDate('expiry_date', '<', today()))
            ->when($this->expiryFilter === 'expiring_soon', fn ($query) => $query
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', today())
                ->whereDate('expiry_date', '<=', today()->addDays(30)))
            ->when($this->expiryFilter === 'no_expiry', fn ($query) => $query->whereNull('expiry_date'))
            ->when($this->expiryFilter === 'valid', fn ($query) => $query->whereDate('expiry_date', '>', today()->addDays(30)))
            ->latest()
            ->paginate(12);

        $employees = HrmEmployee::query()->orderBy('first_name')->get(['id', 'employee_number', 'first_name', 'middle_name', 'last_name']);

        $replacementOptions = filled($this->data['employee_id'] ?? null)
            ? HrmEmployeeDocument::query()
                ->where('employee_id', $this->data['employee_id'])
                ->where('document_type', $this->data['document_type'] ?? '')
                ->whereDoesntHave('newerVersions')
                ->latest()
                ->get()
            : collect();

        return view('livewire.hrm.employee-documents-tab', compact('documents', 'employees', 'replacementOptions'));
    }

    private function resetForm(): void
    {
        $this->data = [
            'employee_id' => '',
            'document_type' => 'identity',
            'title' => '',
            'issue_date' => '',
            'expiry_date' => '',
            'notes' => '',
            'previous_document_id' => '',
        ];
        $this->uploadFile = null;
        $this->resetValidation();
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:EmployeeManagementTab.Employee-documents') ?? false, 403);
    }
}

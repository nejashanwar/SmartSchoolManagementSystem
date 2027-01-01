<?php

namespace App\Livewire\Hrm;

use App\Models\HrmContract;
use App\Models\HrmContractRenewal;
use App\Services\HrmRecruitmentService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ContractRenewalsTab extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $contractTypeFilter = '';

    public string $proposedStartFrom = '';

    public string $proposedStartTo = '';

    public bool $formOpen = false;

    public ?int $contractId = null;

    public array $data = [];

    public ?string $decisionNotes = null;

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmContractRenewal::class);
        $this->resetForm();
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search',
            'statusFilter',
            'contractTypeFilter',
            'proposedStartFrom',
            'proposedStartTo',
        ], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'contractTypeFilter',
            'proposedStartFrom',
            'proposedStartTo',
        ]);

        $this->resetPage();
    }

    public function create(int $contractId): void
    {
        $this->authorizeTab();
        $contract = HrmContract::query()->findOrFail($contractId);
        Gate::authorize('renew', $contract);
        $this->contractId = $contractId;
        $this->data = [
            'proposed_starts_on' => $contract->ends_on?->addDay()->toDateString() ?? today()->toDateString(),
            'proposed_ends_on' => $contract->ends_on?->addYear()->toDateString() ?? '',
            'contract_type' => $contract->contract_type,
            'working_hours_per_week' => $contract->working_hours_per_week,
            'benefits' => $contract->benefits,
            'probation_period_days' => $contract->probation_period_days,
            'reason' => '',
            'salary_terms' => Gate::allows('viewSalaryTerms', $contract) ? ($contract->salary_terms ?? []) : [],
        ];
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $contract = HrmContract::query()->findOrFail($this->contractId);
        Gate::authorize('renew', $contract);

        foreach (['working_hours_per_week', 'probation_period_days'] as $field) {
            if (! isset($this->data[$field]) || $this->data[$field] === '') {
                $this->data[$field] = null;
            }
        }

        if (! isset($this->data['proposed_ends_on']) || $this->data['proposed_ends_on'] === '') {
            $this->data['proposed_ends_on'] = null;
        }

        if (isset($this->data['salary_terms']['base_amount']) && $this->data['salary_terms']['base_amount'] === '') {
            $this->data['salary_terms']['base_amount'] = null;
        }

        $rules = [
            'data.proposed_starts_on' => ['required', 'date'],
            'data.proposed_ends_on' => ['nullable', 'date', 'after_or_equal:data.proposed_starts_on'],
            'data.contract_type' => ['required', Rule::in(['permanent', 'fixed_term', 'temporary', 'probation', 'part_time', 'other'])],
            'data.working_hours_per_week' => ['nullable', 'integer', 'between:1,168'],
            'data.benefits' => ['nullable', 'string', 'max:5000'],
            'data.probation_period_days' => ['nullable', 'integer', 'between:0,730'],
            'data.reason' => ['required', 'string', 'max:5000'],
        ];
        if (auth()->user()?->can('Update:HrmContractSalaryTerms')) {
            $rules['data.salary_terms'] = ['nullable', 'array'];
            $rules['data.salary_terms.base_amount'] = ['nullable', 'numeric', 'min:0', 'max:999999999'];
            $rules['data.salary_terms.currency'] = ['nullable', 'string', 'size:3'];
            $rules['data.salary_terms.reference'] = ['nullable', 'string', 'max:120'];
        }
        $validated = $this->validate($rules)['data'];
        app(HrmRecruitmentService::class)->requestRenewal($contract, $validated);
        $this->formOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Renewal sent for approval'))->success()->send();
    }

    public function decide(int $id, bool $approve): void
    {
        $this->authorizeTab();
        $renewal = HrmContractRenewal::query()->findOrFail($id);
        app(HrmRecruitmentService::class)->decideRenewal($renewal, $approve, $this->decisionNotes);
        $this->decisionNotes = null;
        Notification::make()->title($approve ? __('Renewal approved and new contract created') : __('Renewal rejected'))->success()->send();
    }

    public function cancel(): void
    {
        $this->formOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmContractRenewal::class);
        app(HrmRecruitmentService::class)->syncExpiredContracts();
        $renewals = HrmContractRenewal::query()
            ->with(['contract.employee', 'replacementContract', 'creator', 'decider'])
            ->when(trim($this->search) !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('renewal_number', 'like', '%'.trim($this->search).'%')
                ->orWhereHas('contract', fn ($contract) => $contract
                    ->where('contract_number', 'like', '%'.trim($this->search).'%')
                    ->orWhereHas('employee', fn ($employee) => $employee
                        ->where('employee_number', 'like', '%'.trim($this->search).'%')
                        ->orWhere('first_name', 'like', '%'.trim($this->search).'%')))))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->contractTypeFilter !== '', fn ($query) => $query->where('contract_type', $this->contractTypeFilter))
            ->when($this->proposedStartFrom !== '', fn ($query) => $query->whereDate('proposed_starts_on', '>=', $this->proposedStartFrom))
            ->when($this->proposedStartTo !== '', fn ($query) => $query->whereDate('proposed_starts_on', '<=', $this->proposedStartTo))
            ->latest()
            ->paginate(10);
        $contracts = HrmContract::query()->with('employee')->whereIn('status', ['active', 'approved', 'expired'])
            ->whereDoesntHave('renewals', fn ($query) => $query->where('status', 'pending_approval'))
            ->orderBy('ends_on')->get();

        return view('livewire.hrm.contract-renewals-tab', compact('renewals', 'contracts'));
    }

    private function resetForm(): void
    {
        $this->contractId = null;
        $this->data = ['proposed_starts_on' => today()->toDateString(), 'proposed_ends_on' => '', 'contract_type' => 'permanent',
            'working_hours_per_week' => '', 'benefits' => '', 'probation_period_days' => '', 'reason' => '', 'salary_terms' => []];
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:RecruitmentAndContractsTab.Contract-renewals') ?? false, 403);
    }
}

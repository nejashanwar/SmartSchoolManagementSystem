<?php

namespace App\Services;

use App\Models\HrmApplication;
use App\Models\HrmContract;
use App\Models\HrmContractRenewal;
use App\Models\HrmInterview;
use App\Models\HrmInterviewEvaluation;
use App\Models\HrmPosition;
use App\Models\HrmVacancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class HrmRecruitmentService
{
    public function saveVacancy(array $data, ?HrmVacancy $vacancy = null): HrmVacancy
    {
        $vacancy ? Gate::authorize('update', $vacancy) : Gate::authorize('create', HrmVacancy::class);

        $position = HrmPosition::query()->with('department')->findOrFail($data['position_id']);
        if ((int) $position->department_id !== (int) $data['department_id']
            || $position->status !== 'active' || $position->department->status !== 'active') {
            throw ValidationException::withMessages(['position_id' => __('Choose an active position in the selected department.')]);
        }

        return DB::transaction(function () use ($data, $vacancy): HrmVacancy {
            if ($vacancy && ! in_array($vacancy->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages(['data' => __('Only draft or rejected vacancies can be edited.')]);
            }

            $record = $vacancy ?? new HrmVacancy;
            $before = $record->exists ? $record->only([
                'title', 'department_id', 'position_id', 'employees_required', 'employment_type',
                'opens_on', 'closes_on', 'status',
            ]) : [];
            $record->fill($data);
            if (! $record->exists) {
                $record->vacancy_number = app(CodeGenerator::class)->generate($record, 'vacancy_number', 'VAC', 5);
                $record->created_by = auth()->id();
                $record->status = 'draft';
            } else {
                $record->status = 'draft';
                $record->approved_by = null;
                $record->approved_at = null;
            }
            $record->save();
            app(HrmAuditService::class)->record($vacancy ? 'vacancy.updated' : 'vacancy.created', $record, $before, $record->only([
                'title', 'department_id', 'position_id', 'employees_required', 'employment_type',
                'opens_on', 'closes_on', 'status',
            ]));

            return $record;
        }, attempts: 3);
    }

    public function approveVacancy(HrmVacancy $vacancy): HrmVacancy
    {
        Gate::authorize('approve', $vacancy);
        if ($vacancy->status !== 'draft') {
            throw ValidationException::withMessages(['vacancy' => __('Only a draft vacancy can be approved.')]);
        }
        if ($vacancy->closes_on->lt($vacancy->opens_on) || $vacancy->closes_on->lt(today())) {
            throw ValidationException::withMessages(['vacancy' => __('The application closing date must be today or later and after the opening date.')]);
        }

        return DB::transaction(function () use ($vacancy): HrmVacancy {
            $before = ['status' => $vacancy->status];
            $vacancy->forceFill([
                'status' => $vacancy->opens_on->isFuture() ? 'approved' : 'open',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ])->save();
            app(HrmAuditService::class)->record('vacancy.approved', $vacancy, $before, [
                'status' => $vacancy->status, 'approved_by' => $vacancy->approved_by,
            ]);

            return $vacancy;
        });
    }

    public function syncVacancyStatuses(): void
    {
        HrmVacancy::query()->whereIn('status', ['approved', 'open'])->orderBy('id')->each(function (HrmVacancy $vacancy): void {
            $target = $vacancy->closes_on->lt(today())
                ? 'closed'
                : ($vacancy->opens_on->lte(today()) ? 'open' : 'approved');
            if ($target === $vacancy->status) {
                return;
            }
            $before = ['status' => $vacancy->status];
            $vacancy->forceFill(['status' => $target])->save();
            app(HrmAuditService::class)->record('vacancy.status_changed', $vacancy, $before, ['status' => $target]);
        });
    }

    public function saveApplication(array $data, ?HrmApplication $application = null): HrmApplication
    {
        $application ? Gate::authorize('update', $application) : Gate::authorize('create', HrmApplication::class);

        // Protect the nullable integer column from empty-string values.
        if (! array_key_exists('experience_years', $data) || $data['experience_years'] === '') {
            $data['experience_years'] = null;
        }

        // Validate here as well, so other callers cannot bypass this rule.
        Validator::make($data, [
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
        ])->validate();

        if ($data['experience_years'] !== null) {
            $data['experience_years'] = (int) $data['experience_years'];
        }

        return DB::transaction(function () use ($data, $application): HrmApplication {
            if ($application && ! in_array($application->status, ['draft'], true)) {
                throw ValidationException::withMessages(['data' => __('Submitted applications can only be changed through the status workflow.')]);
            }
            $record = $application ?? new HrmApplication;
            if (! $application && HrmVacancy::query()->whereKey($data['vacancy_id'])
                ->where('status', 'open')->whereDate('opens_on', '<=', today())->whereDate('closes_on', '>=', today())->doesntExist()) {
                throw ValidationException::withMessages(['vacancy_id' => __('Applications can only be registered for an open approved vacancy.')]);
            }
            $before = $record->exists ? $record->only(['applicant_name', 'phone', 'email', 'status']) : [];
            $record->fill($data);
            if (! $record->exists) {
                $record->application_number = app(CodeGenerator::class)->generate($record, 'application_number', 'APP', 6);
                $record->status = 'draft';
            }
            $record->save();
            app(HrmAuditService::class)->record($application ? 'application.updated' : 'application.created', $record, $before, [
                'vacancy_id' => $record->vacancy_id, 'applicant_name' => $record->applicant_name,
                'status' => $record->status,
            ]);

            return $record;
        }, attempts: 3);
    }

    public function transitionApplication(HrmApplication $application, string $target): array
    {
        Gate::authorize('transition', $application);
        $allowed = [
            'draft' => ['submitted'],
            'submitted' => ['under_review', 'rejected'],
            'under_review' => ['shortlisted', 'rejected'],
            'shortlisted' => ['interview', 'rejected'],
            'interview' => ['selected', 'rejected'],
        ];
        if (! in_array($target, $allowed[$application->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => __('That application status change is not allowed.')]);
        }

        if ($target === 'submitted' && ($application->vacancy()->where('status', 'open')
            ->whereDate('opens_on', '<=', today())->whereDate('closes_on', '>=', today())->doesntExist())) {
            throw ValidationException::withMessages(['status' => __('Applications can only be submitted during the approved vacancy period.')]);
        }

        if ($target !== 'selected') {
            return DB::transaction(function () use ($application, $target): array {
                $before = ['status' => $application->status];
                $application->forceFill(['status' => $target])->save();
                app(HrmAuditService::class)->record('application.status_changed', $application, $before, ['status' => $target]);

                return ['application' => $application->refresh(), 'temporary_credentials' => null];
            });
        }

        Gate::authorize('select', $application);

        return DB::transaction(function () use ($application): array {
            $application = HrmApplication::query()->lockForUpdate()->findOrFail($application->getKey());
            $application->loadMissing('vacancy.position', 'vacancy.department');
            if ($application->hired_employee_id) {
                throw ValidationException::withMessages(['application' => __('This applicant already has an employee record.')]);
            }
            if ($application->interviews()->where('status', 'scheduled')->exists()) {
                throw ValidationException::withMessages(['application' => __('Finish the scheduled interview before selection.')]);
            }
            $latestInterview = $application->interviews()->where('status', 'completed')->latest('starts_at')->first();
            if (! $latestInterview || $latestInterview->final_recommendation !== 'shortlist') {
                throw ValidationException::withMessages(['application' => __('A completed interview with a shortlist recommendation is required before selection.')]);
            }

            $nameParts = preg_split('/\s+/u', trim($application->applicant_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $firstName = array_shift($nameParts) ?: trim($application->applicant_name);
            $lastName = count($nameParts) > 0 ? array_pop($nameParts) : null;
            $middleName = $nameParts === [] ? null : implode(' ', $nameParts);
            $category = $application->vacancy->position->is_teaching_position ? 'teaching' : 'administrative';
            $employeeResult = app(HrmEmployeeService::class)->create([
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'phone' => $application->phone,
                'email' => $application->email,
                'department_id' => $application->vacancy->department_id,
                'position_id' => $application->vacancy->position_id,
                'employee_category' => $category,
                'employment_type' => $application->vacancy->employment_type,
                'employment_status' => 'draft',
                'qualifications' => filled($application->qualification) ? [[
                    'qualification' => $application->qualification,
                    'professional_certifications' => $application->experience_details,
                ]] : [],
            ]);
            $employee = $employeeResult['employee'];
            $contract = $this->createDraftContract($employee->getKey(), $application->vacancy->employment_type);
            $before = ['status' => $application->status, 'hired_employee_id' => null];
            $application->forceFill(['status' => 'selected', 'hired_employee_id' => $employee->getKey()])->save();
            app(HrmAuditService::class)->record('application.selected', $application, $before, [
                'status' => 'selected', 'hired_employee_id' => $employee->getKey(),
                'contract_id' => $contract->getKey(),
            ]);

            return ['application' => $application->refresh(), 'employee' => $employee, 'contract' => $contract,
                'temporary_credentials' => $employeeResult['temporary_credentials']];
        }, attempts: 3);
    }

    public function scheduleInterview(array $data, ?HrmInterview $interview = null): HrmInterview
    {
        $interview ? Gate::authorize('update', $interview) : Gate::authorize('create', HrmInterview::class);

        return DB::transaction(function () use ($data, $interview): HrmInterview {
            if ($interview && $interview->status !== 'scheduled') {
                throw ValidationException::withMessages(['interview' => __('Only scheduled interviews can be changed.')]);
            }
            $application = HrmApplication::query()->lockForUpdate()->findOrFail($data['application_id']);
            if (! in_array($application->status, ['shortlisted', 'interview'], true)) {
                throw ValidationException::withMessages(['application_id' => __('Only shortlisted applicants can be scheduled for interview.')]);
            }
            $record = $interview ?? new HrmInterview;
            $before = $record->exists ? $record->only(['starts_at', 'ends_at', 'location', 'status']) : [];
            $record->fill(collect($data)->except(['panel_user_ids'])->all());
            if (! $record->exists) {
                $record->created_by = auth()->id();
            }
            $record->save();
            $record->panel()->sync($data['panel_user_ids'] ?? []);
            if ($application->status === 'shortlisted') {
                Gate::authorize('transition', $application);
                $application->forceFill(['status' => 'interview'])->save();
                app(HrmAuditService::class)->record('application.status_changed', $application, ['status' => 'shortlisted'], ['status' => 'interview']);
            }
            app(HrmAuditService::class)->record($interview ? 'interview.updated' : 'interview.scheduled', $record, $before, [
                'application_id' => $application->getKey(), 'starts_at' => $record->starts_at?->toIso8601String(),
                'panel_user_ids' => $record->panel()->pluck('users.id')->all(),
            ]);

            return $record->load(['application', 'panel']);
        }, attempts: 3);
    }

    public function evaluateInterview(HrmInterview $interview, array $data): HrmInterviewEvaluation
    {
        Gate::authorize('evaluate', $interview);
        if (! $interview->panel()->whereKey(auth()->id())->exists()) {
            throw ValidationException::withMessages(['interview' => __('Only an assigned panel member can submit an interview evaluation.')]);
        }
        if ($interview->status !== 'scheduled') {
            throw ValidationException::withMessages(['interview' => __('Only scheduled interviews can receive an evaluation.')]);
        }

        if (! array_key_exists('score', $data) || $data['score'] === '') {
            $data['score'] = null;
        }

        $data = Validator::make($data, [
            'score' => ['nullable', 'integer', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'recommendation' => ['required', 'string', 'in:shortlist,reject,reinterview'],
        ])->validate();

        $evaluation = HrmInterviewEvaluation::query()->updateOrCreate(
            ['interview_id' => $interview->getKey(), 'evaluator_id' => auth()->id()],
            $data,
        );
        app(HrmAuditService::class)->record('interview.evaluated', $evaluation, [], [
            'interview_id' => $interview->getKey(), 'score' => $evaluation->score,
            'recommendation' => $evaluation->recommendation,
        ]);

        return $evaluation;
    }

    public function finalizeInterview(HrmInterview $interview, string $recommendation, ?string $notes = null): HrmInterview
    {
        Gate::authorize('finalize', $interview);
        if (! in_array($recommendation, ['shortlist', 'reject', 'reinterview'], true)) {
            throw ValidationException::withMessages(['recommendation' => __('Choose an allowed final recommendation.')]);
        }
        Validator::make(['notes' => $notes], [
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();
        if ($interview->status !== 'scheduled' || ! $interview->evaluations()->exists()) {
            throw ValidationException::withMessages(['interview' => __('A scheduled interview with at least one evaluation is required before finalizing.')]);
        }

        return DB::transaction(function () use ($interview, $recommendation, $notes): HrmInterview {
            $before = ['status' => $interview->status, 'final_recommendation' => $interview->final_recommendation];
            $interview->forceFill(['status' => 'completed', 'final_recommendation' => $recommendation, 'notes' => $notes])->save();
            if ($recommendation === 'reject') {
                $application = $interview->application()->lockForUpdate()->firstOrFail();
                Gate::authorize('transition', $application);
                $applicationBefore = ['status' => $application->status];
                $application->forceFill(['status' => 'rejected'])->save();
                app(HrmAuditService::class)->record('application.status_changed', $application, $applicationBefore, ['status' => 'rejected']);
            }
            app(HrmAuditService::class)->record('interview.finalized', $interview, $before, [
                'status' => $interview->status, 'final_recommendation' => $recommendation,
            ]);

            return $interview;
        });
    }

    public function saveContract(array $data, ?HrmContract $contract = null): HrmContract
    {
        $contract ? Gate::authorize('update', $contract) : Gate::authorize('create', HrmContract::class);

        // Defensive normalization: optional database integer columns
        // must receive NULL instead of an empty string.
        foreach (['working_hours_per_week', 'probation_period_days'] as $field) {
            if (! array_key_exists($field, $data) || $data[$field] === '') {
                $data[$field] = null;
            }
        }

        if (($data['ends_on'] ?? null) === '') {
            $data['ends_on'] = null;
        }

        return DB::transaction(function () use ($data, $contract): HrmContract {
            if ($contract && ! in_array($contract->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages(['contract' => __('Only draft or rejected contracts can be edited.')]);
            }
            $record = $contract ?? new HrmContract;
            $before = $record->exists ? $record->only(['contract_type', 'starts_on', 'ends_on', 'status']) : [];
            $record->fill($data);
            if (! auth()->user()?->can('Update:HrmContractSalaryTerms')) {
                $record->salary_terms = $contract?->salary_terms;
            }
            if (! $record->exists) {
                $record->contract_number = app(CodeGenerator::class)->generate($record, 'contract_number', 'CON', 6);
                $record->status = 'draft';
                $record->created_by = auth()->id();
            } else {
                $record->status = 'draft';
                $record->approved_by = null;
                $record->approved_at = null;
            }
            $record->save();
            app(HrmAuditService::class)->record($contract ? 'contract.updated' : 'contract.created', $record, $before, [
                'employee_id' => $record->employee_id, 'contract_type' => $record->contract_type,
                'starts_on' => $record->starts_on?->toDateString(), 'ends_on' => $record->ends_on?->toDateString(),
                'status' => $record->status,
            ]);

            return $record;
        }, attempts: 3);
    }

    private function createDraftContract(int $employeeId, string $contractType): HrmContract
    {
        $contract = new HrmContract;
        $contract->forceFill([
            'contract_number' => app(CodeGenerator::class)->generate($contract, 'contract_number', 'CON', 6),
            'employee_id' => $employeeId,
            'contract_type' => $contractType,
            'starts_on' => today(),
            'status' => 'draft',
            'created_by' => auth()->id(),
        ])->save();
        app(HrmAuditService::class)->record('contract.created', $contract, [], [
            'employee_id' => $employeeId, 'contract_type' => $contractType, 'status' => 'draft',
        ]);

        return $contract;
    }

    public function submitContract(HrmContract $contract): HrmContract
    {
        Gate::authorize('submit', $contract);
        if ($contract->status !== 'draft') {
            throw ValidationException::withMessages(['contract' => __('Only a draft contract can be sent for approval.')]);
        }
        $contract->forceFill(['status' => 'pending_approval'])->save();
        app(HrmAuditService::class)->record('contract.submitted', $contract, ['status' => 'draft'], ['status' => 'pending_approval']);

        return $contract;
    }

    public function decideContract(HrmContract $contract, bool $approve, ?string $notes = null): HrmContract
    {
        Gate::authorize('approve', $contract);
        if ($contract->status !== 'pending_approval') {
            throw ValidationException::withMessages(['contract' => __('Only pending contracts can be approved or rejected.')]);
        }

        return DB::transaction(function () use ($contract, $approve, $notes): HrmContract {
            $before = ['status' => $contract->status];
            $contract->forceFill([
                'status' => $approve ? ($contract->starts_on->lte(today()) ? 'active' : 'approved') : 'rejected',
                'approved_by' => $approve ? auth()->id() : null,
                'approved_at' => $approve ? now() : null,
                'notes' => $notes ?: $contract->notes,
            ])->save();
            app(HrmAuditService::class)->record($approve ? 'contract.approved' : 'contract.rejected', $contract, $before, [
                'status' => $contract->status, 'approved_by' => $contract->approved_by,
            ]);

            return $contract;
        });
    }

    public function terminateContract(HrmContract $contract, string $reason): HrmContract
    {
        Gate::authorize('terminate', $contract);
        if (! in_array($contract->status, ['active', 'approved'], true)) {
            throw ValidationException::withMessages(['contract' => __('Only an approved or active contract can be terminated.')]);
        }

        return DB::transaction(function () use ($contract, $reason): HrmContract {
            $before = ['status' => $contract->status];
            $notes = trim((string) $contract->notes);
            $contract->forceFill([
                'status' => 'terminated',
                'notes' => trim($notes."\n".__('Termination reason').': '.trim($reason)),
            ])->save();
            app(HrmAuditService::class)->record('contract.terminated', $contract, $before, [
                'status' => 'terminated', 'reason' => trim($reason),
            ]);

            return $contract;
        });
    }

    public function syncExpiredContracts(): void
    {
        HrmContract::query()->where('status', 'approved')->whereDate('starts_on', '<=', today())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))
            ->orderBy('id')->each(function (HrmContract $contract): void {
                $contract->forceFill(['status' => 'active'])->save();
                app(HrmAuditService::class)->record('contract.activated', $contract, ['status' => 'approved'], ['status' => 'active']);
            });
        HrmContract::query()->whereIn('status', ['active', 'approved'])->whereDate('ends_on', '<', today())
            ->orderBy('id')->each(function (HrmContract $contract): void {
                $before = ['status' => $contract->status];
                $contract->forceFill(['status' => 'expired'])->save();
                app(HrmAuditService::class)->record('contract.expired', $contract, $before, ['status' => 'expired']);
            });
    }

    public function requestRenewal(HrmContract $contract, array $data): HrmContractRenewal
    {
        Gate::authorize('renew', $contract);
        if (! in_array($contract->status, ['active', 'approved', 'expired'], true)) {
            throw ValidationException::withMessages(['contract' => __('Only approved, active or expired contracts can be renewed.')]);
        }

        foreach (['working_hours_per_week', 'probation_period_days', 'proposed_ends_on'] as $field) {
            if (! isset($data[$field]) || $data[$field] === '') {
                $data[$field] = null;
            }
        }

        if (isset($data['salary_terms']['base_amount']) && $data['salary_terms']['base_amount'] === '') {
            $data['salary_terms']['base_amount'] = null;
        }

        $rules = [
            'proposed_starts_on' => ['required', 'date'],
            'proposed_ends_on' => ['nullable', 'date', 'after_or_equal:proposed_starts_on'],
            'contract_type' => ['required', 'string', 'in:permanent,fixed_term,temporary,probation,part_time,other'],
            'working_hours_per_week' => ['nullable', 'integer', 'between:1,168'],
            'benefits' => ['nullable', 'string', 'max:5000'],
            'probation_period_days' => ['nullable', 'integer', 'between:0,730'],
            'reason' => ['required', 'string', 'max:5000'],
        ];

        if (auth()->user()?->can('Update:HrmContractSalaryTerms')) {
            $rules['salary_terms'] = ['nullable', 'array'];
            $rules['salary_terms.base_amount'] = ['nullable', 'numeric', 'min:0', 'max:999999999'];
            $rules['salary_terms.currency'] = ['nullable', 'string', 'size:3'];
            $rules['salary_terms.reference'] = ['nullable', 'string', 'max:120'];
        }

        $data = Validator::make($data, $rules)->validate();

        return DB::transaction(function () use ($contract, $data): HrmContractRenewal {
            $contract = HrmContract::query()->lockForUpdate()->findOrFail($contract->getKey());
            if ($contract->renewals()->where('status', 'pending_approval')->exists()) {
                throw ValidationException::withMessages(['contract' => __('A contract renewal is already awaiting approval.')]);
            }
            $renewal = new HrmContractRenewal;
            $renewal->fill($data);
            $renewal->forceFill([
                'renewal_number' => app(CodeGenerator::class)->generate($renewal, 'renewal_number', 'REN', 6),
                'contract_id' => $contract->getKey(), 'status' => 'pending_approval', 'created_by' => auth()->id(),
                'salary_terms' => auth()->user()?->can('Update:HrmContractSalaryTerms') ? ($data['salary_terms'] ?? null) : $contract->salary_terms,
            ])->save();
            app(HrmAuditService::class)->record('contract.renewal_requested', $renewal, [], [
                'contract_id' => $contract->getKey(), 'proposed_starts_on' => $renewal->proposed_starts_on?->toDateString(),
                'proposed_ends_on' => $renewal->proposed_ends_on?->toDateString(), 'status' => $renewal->status,
            ]);

            return $renewal;
        }, attempts: 3);
    }

    public function decideRenewal(HrmContractRenewal $renewal, bool $approve, ?string $notes = null): HrmContractRenewal
    {
        Gate::authorize('decide', $renewal);
        if ($renewal->status !== 'pending_approval') {
            throw ValidationException::withMessages(['renewal' => __('Only a pending renewal can be decided.')]);
        }

        return DB::transaction(function () use ($renewal, $approve, $notes): HrmContractRenewal {
            $renewal->loadMissing('contract.employee');
            if ($approve) {
                $replacement = new HrmContract;
                $replacement->forceFill([
                    'contract_number' => app(CodeGenerator::class)->generate($replacement, 'contract_number', 'CON', 6),
                    'employee_id' => $renewal->contract->employee_id,
                    'contract_type' => $renewal->contract_type,
                    'starts_on' => $renewal->proposed_starts_on,
                    'ends_on' => $renewal->proposed_ends_on,
                    'salary_terms' => $renewal->salary_terms,
                    'working_hours_per_week' => $renewal->working_hours_per_week,
                    'benefits' => $renewal->benefits,
                    'probation_period_days' => $renewal->probation_period_days,
                    'status' => $renewal->proposed_ends_on?->lt(today())
                        ? 'expired'
                        : ($renewal->proposed_starts_on->lte(today()) ? 'active' : 'approved'),
                    'created_by' => auth()->id(), 'approved_by' => auth()->id(), 'approved_at' => now(),
                    'previous_contract_id' => $renewal->contract_id,
                ])->save();
                $renewal->contract->forceFill(['status' => 'renewed'])->save();
                $renewal->replacement_contract_id = $replacement->getKey();
                app(HrmAuditService::class)->record('contract.renewal_contract_created', $replacement, [], [
                    'previous_contract_id' => $renewal->contract_id, 'status' => $replacement->status,
                ]);
            }
            $before = ['status' => $renewal->status];
            $renewal->forceFill([
                'status' => $approve ? 'approved' : 'rejected', 'decided_by' => auth()->id(),
                'decided_at' => now(), 'decision_notes' => $notes,
            ])->save();
            app(HrmAuditService::class)->record($approve ? 'contract.renewal_approved' : 'contract.renewal_rejected', $renewal, $before, [
                'status' => $renewal->status, 'replacement_contract_id' => $renewal->replacement_contract_id,
            ]);

            return $renewal;
        }, attempts: 3);
    }
}

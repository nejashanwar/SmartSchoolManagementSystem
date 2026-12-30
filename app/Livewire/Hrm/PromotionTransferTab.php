<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmEmployee;
use App\Models\HrmPosition;
use App\Models\HrmPromotion;
use App\Models\HrmTransfer;
use App\Services\HrmEmployeeLifecycleService;
use Livewire\Component;

class PromotionTransferTab extends Component
{
    public array $promotion = ['employee_id' => '', 'new_position_id' => '', 'effective_date' => '', 'reason' => '', 'previous_salary_reference' => '', 'new_salary_reference' => ''];

    public array $transfer = ['employee_id' => '', 'new_department_id' => '', 'new_position_id' => '', 'effective_date' => '', 'reason' => ''];

    public function createPromotion(): void
    {
        $d = $this->validate(['promotion.employee_id' => ['required', 'exists:hr_employees,id'], 'promotion.new_position_id' => ['required', 'exists:hr_positions,id'], 'promotion.effective_date' => ['required', 'date'], 'promotion.reason' => ['required', 'string', 'max:3000'], 'promotion.previous_salary_reference' => ['nullable', 'string', 'max:80'], 'promotion.new_salary_reference' => ['nullable', 'string', 'max:80']])['promotion'];
        app(HrmEmployeeLifecycleService::class)->createPromotion($d);
        $this->dispatch('notify', message: __('Promotion submitted as draft.'));
    }

    public function createTransfer(): void
    {
        $d = $this->validate(['transfer.employee_id' => ['required', 'exists:hr_employees,id'], 'transfer.new_department_id' => ['required', 'exists:hr_departments,id'], 'transfer.new_position_id' => ['required', 'exists:hr_positions,id'], 'transfer.effective_date' => ['required', 'date'], 'transfer.reason' => ['required', 'string', 'max:3000']])['transfer'];
        app(HrmEmployeeLifecycleService::class)->createTransfer($d);
        $this->dispatch('notify', message: __('Transfer submitted as draft.'));
    }

    public function act(string $kind, int $id, string $action): void
    {
        app(HrmEmployeeLifecycleService::class)->advanceChange($kind, $id, $action);
    }

    public function approveBudget(int $id): void
    {
        app(HrmEmployeeLifecycleService::class)->approveTransferBudget(HrmTransfer::findOrFail($id));
    }

    public function render()
    {
        return view('livewire.hrm.promotion-transfer-tab', ['employees' => HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->with(['department', 'position'])->orderBy('first_name')->get(), 'departments' => HrmDepartment::where('status', 'active')->orderBy('name')->get(), 'positions' => HrmPosition::where('status', 'active')->with('department')->orderBy('title')->get(), 'promotions' => HrmPromotion::with(['employee', 'previousPosition', 'newPosition'])->latest()->paginate(10, pageName: 'promotionsPage'), 'transfers' => HrmTransfer::with(['employee', 'previousDepartment', 'newDepartment', 'previousPosition', 'newPosition'])->latest()->paginate(10, pageName: 'transfersPage')]);
    }
}

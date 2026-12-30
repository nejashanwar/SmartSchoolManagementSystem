<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDisciplinaryCase;
use App\Models\HrmEmployee;
use App\Models\HrmPromotion;
use App\Models\HrmSeparation;
use App\Models\HrmTransfer;
use Livewire\Component;

class EmploymentLifecycleHistoryTab extends Component
{
    public ?int $employeeId = null;

    public function render()
    {
        abort_unless(auth()->user()?->can('ViewAny:HrmEmployeeLifecycleHistory'), 403);
        $employee = HrmEmployee::find($this->employeeId);
        $promotions = HrmPromotion::with(['employee', 'previousPosition', 'newPosition'])->when($employee, fn ($q) => $q->where('employee_id', $employee->getKey()))->latest()->paginate(8, pageName: 'historyPromotions');
        $transfers = HrmTransfer::with(['employee', 'previousDepartment', 'newDepartment', 'previousPosition', 'newPosition'])->when($employee, fn ($q) => $q->where('employee_id', $employee->getKey()))->latest()->paginate(8, pageName: 'historyTransfers');
        $cases = HrmDisciplinaryCase::query()->when(! auth()->user()?->can('View:DisciplinaryCase'), fn ($q) => $q->whereRaw('1 = 0'))->with('employee')->when($employee, fn ($q) => $q->where('employee_id', $employee->getKey()))->latest()->paginate(8, pageName: 'historyCases');
        $separations = HrmSeparation::with('employee')->when($employee, fn ($q) => $q->where('employee_id', $employee->getKey()))->latest()->paginate(8, pageName: 'historySeparations');

        return view('livewire.hrm.employment-lifecycle-history-tab', ['employees' => HrmEmployee::orderBy('first_name')->get(), 'promotions' => $promotions, 'transfers' => $transfers, 'cases' => $cases, 'separations' => $separations]);
    }
}

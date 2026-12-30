<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployeeClearance;
use App\Services\HrmEmployeeLifecycleService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class EmployeeClearanceTab extends Component
{
    public array $updates = [];

    public function save(int $id): void
    {
        $clearance = HrmEmployeeClearance::findOrFail($id);
        $input = $this->updates[$id] ?? [];
        $d = validator(['status' => $input['status'] ?? $clearance->status, 'notes' => $input['notes'] ?? $clearance->notes], ['status' => ['required', Rule::in(['pending', 'cleared', 'not_applicable'])], 'notes' => ['nullable', 'string', 'max:2000']])->validate();
        app(HrmEmployeeLifecycleService::class)->updateClearance($clearance, $d);
    }

    public function render()
    {
        return view('livewire.hrm.employee-clearance-tab', ['clearances' => HrmEmployeeClearance::with(['separation.employee'])->whereHas('separation', fn ($q) => $q->where('status', 'clearance'))->latest()->paginate(20)]);
    }
}

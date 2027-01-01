<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmEmployeeSalaryStructure extends Model
{
    protected $table = 'hr_employee_salary_structures';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function salaryStructure(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryStructure::class, 'salary_structure_id');
    }

    public function salaryStructureVersion(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryStructureVersion::class, 'salary_structure_version_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HrmEmployeeSalaryAllocation::class, 'employee_salary_structure_id');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(HrmPayrollItem::class, 'employee_salary_structure_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

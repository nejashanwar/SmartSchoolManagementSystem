<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmSalaryStructureVersion extends Model
{
    protected $table = 'hr_salary_structure_versions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'basic_salary' => 'decimal:2',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'change_summary' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function salaryStructure(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryStructure::class, 'salary_structure_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(HrmSalaryStructureComponent::class, 'salary_structure_version_id');
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(HrmEmployeeSalaryStructure::class, 'salary_structure_version_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

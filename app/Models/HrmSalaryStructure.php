<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmSalaryStructure extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_salary_structures';

    protected $guarded = ['id'];

    public function salaryGrade(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryGrade::class, 'salary_grade_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(HrmSalaryStructureVersion::class, 'salary_structure_id')
            ->orderByDesc('version_number');
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(HrmEmployeeSalaryStructure::class, 'salary_structure_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

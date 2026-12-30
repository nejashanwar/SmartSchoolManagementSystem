<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmSalaryStructure extends Model
{
    protected $table = 'hr_salary_structures';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['basic_salary' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date', 'approved_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class);
    }

    public function salaryGrade(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryGrade::class, 'salary_grade_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(HrmEmployeeSalaryComponent::class, 'salary_structure_id');
    }
}

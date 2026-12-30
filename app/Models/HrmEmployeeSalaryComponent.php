<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmEmployeeSalaryComponent extends Model
{
    protected $table = 'hr_employee_salary_components';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'percentage_rate' => 'decimal:4', 'effective_from' => 'date', 'effective_to' => 'date', 'is_active' => 'boolean'];
    }

    public function salaryComponent(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryComponent::class, 'salary_component_id');
    }
}

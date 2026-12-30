<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmSalaryComponent extends Model
{
    protected $table = 'hr_salary_components';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['default_amount' => 'decimal:2', 'percentage_rate' => 'decimal:4', 'formula_config' => 'array', 'effective_from' => 'date', 'effective_to' => 'date', 'is_active' => 'boolean', 'requires_approval' => 'boolean'];
    }
}

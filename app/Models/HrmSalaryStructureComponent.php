<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmSalaryStructureComponent extends Model
{
    protected $table = 'hr_salary_structure_components';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'percentage_rate' => 'decimal:4',
            'calculation_config' => 'array',
            'is_mandatory' => 'boolean',
        ];
    }

    public function salaryStructureVersion(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryStructureVersion::class, 'salary_structure_version_id');
    }

    public function salaryComponent(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryComponent::class, 'salary_component_id');
    }
}

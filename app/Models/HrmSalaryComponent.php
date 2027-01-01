<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmSalaryComponent extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_salary_components';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'percentage_rate' => 'decimal:4',
            'formula_config' => 'array',
            'formula_version' => 'integer',
            'is_taxable' => 'boolean',
            'is_pensionable' => 'boolean',
            'affects_net_salary' => 'boolean',
            'requires_approval' => 'boolean',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function structureComponents(): HasMany
    {
        return $this->hasMany(HrmSalaryStructureComponent::class, 'salary_component_id');
    }

    public function payrollItemComponents(): HasMany
    {
        return $this->hasMany(HrmPayrollItemComponent::class, 'salary_component_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

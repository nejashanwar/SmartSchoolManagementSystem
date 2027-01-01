<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmPayrollItemComponent extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_payroll_item_components';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'basis_amount' => 'decimal:2',
            'rate' => 'decimal:4',
            'amount' => 'decimal:2',
            'formula_version' => 'integer',
            'calculation_details' => 'array',
        ];
    }

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollItem::class, 'payroll_item_id');
    }

    public function salaryComponent(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryComponent::class, 'salary_component_id');
    }
}

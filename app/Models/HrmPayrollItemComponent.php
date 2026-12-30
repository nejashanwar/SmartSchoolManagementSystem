<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmPayrollItemComponent extends Model
{
    protected $table = 'hr_payroll_item_components';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['basis_amount' => 'decimal:2', 'rate' => 'decimal:4', 'amount' => 'decimal:2', 'calculation_details' => 'array'];
    }
}

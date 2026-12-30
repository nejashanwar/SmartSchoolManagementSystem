<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmPayrollPayment extends Model
{
    protected $table = 'hr_payroll_payments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'decimal:2', 'confirmed_at' => 'datetime', 'reversed_at' => 'datetime'];
    }
}

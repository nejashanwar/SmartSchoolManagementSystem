<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmSalaryGrade extends Model
{
    protected $table = 'hr_salary_grades';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

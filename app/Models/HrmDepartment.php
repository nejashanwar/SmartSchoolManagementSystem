<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmDepartment extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_departments';

    protected $fillable = ['name', 'code', 'description', 'head_employee_id', 'status'];

    public function positions(): HasMany
    {
        return $this->hasMany(HrmPosition::class, 'department_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmEmployee::class, 'department_id');
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'head_employee_id');
    }
}

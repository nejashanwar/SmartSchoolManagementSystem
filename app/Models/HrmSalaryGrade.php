<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmSalaryGrade extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_salary_grades';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'minimum_salary' => 'decimal:2',
            'maximum_salary' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function structures(): HasMany
    {
        return $this->hasMany(HrmSalaryStructure::class, 'salary_grade_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

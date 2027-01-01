<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmPosition extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_positions';

    protected $fillable = [
        'department_id',
        'title',
        'code',
        'description',
        'minimum_qualification',
        'salary_grade_reference',
        'status',
        'is_teaching_position',
    ];

    protected function casts(): array
    {
        return ['is_teaching_position' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmDepartment::class, 'department_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmEmployee::class, 'position_id');
    }
}

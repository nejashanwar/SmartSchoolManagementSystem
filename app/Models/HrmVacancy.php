<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmVacancy extends Model
{
    protected $table = 'hr_vacancies';

    protected $fillable = [
        'vacancy_number', 'title', 'department_id', 'position_id', 'employees_required',
        'job_description', 'qualification_requirements', 'experience_requirements',
        'employment_type', 'opens_on', 'closes_on', 'status', 'created_by',
        'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['opens_on' => 'date', 'closes_on' => 'date', 'approved_at' => 'datetime'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmDepartment::class, 'department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(HrmPosition::class, 'position_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(HrmApplication::class, 'vacancy_id');
    }
}

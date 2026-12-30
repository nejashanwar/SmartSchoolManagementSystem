<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmApplication extends Model
{
    protected $table = 'hr_applications';

    protected $fillable = [
        'application_number', 'vacancy_id', 'applicant_name', 'phone', 'email',
        'qualification', 'experience_years', 'experience_details', 'application_date',
        'status', 'notes', 'hired_employee_id',
    ];

    protected function casts(): array
    {
        return ['application_date' => 'date'];
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(HrmVacancy::class, 'vacancy_id');
    }

    public function hiredEmployee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'hired_employee_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(HrmApplicationDocument::class, 'application_id');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(HrmInterview::class, 'application_id');
    }
}

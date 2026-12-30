<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmEmployeeQualification extends Model
{
    protected $table = 'hr_employee_qualifications';

    protected $fillable = [
        'employee_id',
        'education_level',
        'institution',
        'field_of_study',
        'qualification',
        'graduation_year',
        'professional_certifications',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }
}

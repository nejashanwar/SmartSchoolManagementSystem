<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    protected $fillable = ['name', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function admissionApplications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class);
    }

    public function sections(): HasMany { return $this->hasMany(Section::class); }

    public function monthlyFees(): HasMany
    {
        return $this->hasMany(GradeMonthlyFee::class);
    }

    public function feeInvoices(): HasMany
    {
        return $this->hasMany(StudentFeeInvoice::class);
    }
    public function registrationFees(): HasMany
{
    return $this->hasMany(GradeRegistrationFee::class);
}

public function academicEnrollments(): HasMany
{
    return $this->hasMany(StudentAcademicEnrollment::class);
}
    
}

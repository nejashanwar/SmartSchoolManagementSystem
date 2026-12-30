<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmSeparation extends Model
{
    protected $table = 'hr_separations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['notice_date' => 'date', 'last_working_date' => 'date', 'reviewed_at' => 'datetime', 'approved_at' => 'datetime', 'settlement_approved_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(HrmEmployee::class);
    }

    public function clearances()
    {
        return $this->hasMany(HrmEmployeeClearance::class, 'separation_id');
    }

    public function payments()
    {
        return $this->hasMany(HrmSeparationPayment::class, 'separation_id');
    }
}

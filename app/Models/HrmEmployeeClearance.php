<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmEmployeeClearance extends Model
{
    protected $table = 'hr_employee_clearances';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['cleared_at' => 'datetime'];
    }

    public function separation()
    {
        return $this->belongsTo(HrmSeparation::class, 'separation_id');
    }
}

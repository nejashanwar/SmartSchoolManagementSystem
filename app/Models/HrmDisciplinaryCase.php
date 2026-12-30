<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmDisciplinaryCase extends Model
{
    protected $table = 'hr_disciplinary_cases';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['incident_date' => 'date', 'review_date' => 'date', 'decided_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(HrmEmployee::class);
    }

    public function actions()
    {
        return $this->hasMany(HrmDisciplinaryAction::class, 'disciplinary_case_id');
    }
}

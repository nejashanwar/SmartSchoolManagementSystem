<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmDisciplinaryAction extends Model
{
    protected $table = 'hr_disciplinary_actions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['effective_date' => 'date'];
    }

    public function disciplinaryCase()
    {
        return $this->belongsTo(HrmDisciplinaryCase::class, 'disciplinary_case_id');
    }
}

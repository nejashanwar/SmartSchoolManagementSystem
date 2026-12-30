<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmEmployeeTraining extends Model
{
    protected $table = 'hr_employee_trainings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['registered_on' => 'date', 'attended' => 'boolean', 'assessment_result' => 'decimal:2', 'completed_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(HrmTrainingProgram::class, 'training_program_id');
    }
}

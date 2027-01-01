<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmTrainingProgram extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_training_programs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'budget' => 'decimal:2', 'objectives' => 'array'];
    }

    public function employeeTrainings(): HasMany
    {
        return $this->hasMany(HrmEmployeeTraining::class, 'training_program_id');
    }
}

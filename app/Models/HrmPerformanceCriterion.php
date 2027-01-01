<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmPerformanceCriterion extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_performance_criteria';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['weight' => 'decimal:3', 'maximum_score' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmDepartment::class, 'department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(HrmPosition::class, 'position_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmDevelopmentPlan extends Model
{
    protected $table = 'hr_development_plans';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['required_skills' => 'array', 'target_date' => 'date', 'progress_percent' => 'integer', 'reviewed_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function performanceReview(): BelongsTo
    {
        return $this->belongsTo(HrmPerformanceReview::class, 'performance_review_id');
    }
}

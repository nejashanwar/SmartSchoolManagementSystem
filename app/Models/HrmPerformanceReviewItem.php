<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmPerformanceReviewItem extends Model
{
    protected $table = 'hr_performance_review_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['criterion_snapshot' => 'array', 'score' => 'decimal:2', 'maximum_score' => 'decimal:2', 'weight' => 'decimal:3', 'weighted_score' => 'decimal:4'];
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(HrmPerformanceCriterion::class, 'performance_criterion_id');
    }
}

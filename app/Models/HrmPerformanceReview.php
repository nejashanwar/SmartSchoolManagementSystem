<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmPerformanceReview extends Model
{
    protected $table = 'hr_performance_reviews';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['period_starts_on' => 'date', 'period_ends_on' => 'date', 'review_date' => 'date', 'total_score' => 'decimal:4', 'maximum_score' => 'decimal:4', 'percentage_score' => 'decimal:3', 'reviewed_at' => 'datetime', 'approved_at' => 'datetime', 'acknowledged_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(HrmPerformanceReviewItem::class, 'performance_review_id');
    }
}

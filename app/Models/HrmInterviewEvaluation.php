<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmInterviewEvaluation extends Model
{
    protected $table = 'hr_interview_evaluations';

    protected $fillable = ['interview_id', 'evaluator_id', 'score', 'notes', 'recommendation'];

    public function interview(): BelongsTo
    {
        return $this->belongsTo(HrmInterview::class, 'interview_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}

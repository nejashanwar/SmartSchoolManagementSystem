<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmInterview extends Model
{
    protected $table = 'hr_interviews';

    protected $fillable = [
        'application_id', 'starts_at', 'ends_at', 'location', 'status',
        'final_recommendation', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(HrmApplication::class, 'application_id');
    }

    public function panel(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'hr_interview_panel', 'interview_id', 'user_id')->withTimestamps();
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(HrmInterviewEvaluation::class, 'interview_id');
    }
}

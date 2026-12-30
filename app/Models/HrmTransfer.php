<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmTransfer extends Model
{
    protected $table = 'hr_transfers';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'budget_review_required' => 'boolean', 'budget_review_approved' => 'boolean', 'reviewed_at' => 'datetime', 'approved_at' => 'datetime', 'became_effective_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(HrmEmployee::class);
    }

    public function previousDepartment()
    {
        return $this->belongsTo(HrmDepartment::class, 'previous_department_id');
    }

    public function newDepartment()
    {
        return $this->belongsTo(HrmDepartment::class, 'new_department_id');
    }

    public function previousPosition()
    {
        return $this->belongsTo(HrmPosition::class, 'previous_position_id');
    }

    public function newPosition()
    {
        return $this->belongsTo(HrmPosition::class, 'new_position_id');
    }
}

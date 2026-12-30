<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmPromotion extends Model
{
    protected $table = 'hr_promotions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'reviewed_at' => 'datetime', 'approved_at' => 'datetime', 'became_effective_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(HrmEmployee::class);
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

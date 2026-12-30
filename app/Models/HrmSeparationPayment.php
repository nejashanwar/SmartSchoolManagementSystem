<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmSeparationPayment extends Model
{
    protected $table = 'hr_separation_payments';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['payment_date' => 'date'];
    }

    public function separation()
    {
        return $this->belongsTo(HrmSeparation::class, 'separation_id');
    }
}

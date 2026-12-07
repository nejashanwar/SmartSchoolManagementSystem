<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Distribution extends Model
{
    protected $fillable = [
        'distribution_number',
        'recipient_type',
        'recipient_user_id',
        'recipient_student_id',
        'recipient_section_id',
        'recipient_name',
        'recipient_reference',
        'department_name',
        'recipient_details',
        'store_id',
        'purpose',
        'notes',
        'status',
        'created_by',
        'issued_by',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function recipientStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'recipient_student_id');
    }

    public function recipientSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'recipient_section_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DistributionItem::class);
    }

    public function stockReturns(): HasMany
    {
        return $this->hasMany(StockReturn::class);
    }
}

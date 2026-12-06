<?php

namespace App\Models;

use App\Services\CodeGenerator;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'phone',
        'alternate_phone',
        'email',
        'tax_number',
        'address',
        'payment_terms_days',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'payment_terms_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $supplier): void {
            if (blank($supplier->code)) {
                $supplier->code = app(CodeGenerator::class)->generate(
                    new self,
                    'code',
                    'SUP',
                );
            }
        });
    }
}

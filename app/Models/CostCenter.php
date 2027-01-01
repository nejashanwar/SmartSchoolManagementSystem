<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostCenter extends Model
{
    use HasGeneratedCode;

    protected $fillable = [
        'code', 'name', 'description', 'parent_id', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function revenues(): HasMany
    {
        return $this->hasMany(FinanceRevenue::class);
    }

    public function grants(): HasMany
    {
        return $this->hasMany(Grant::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(FinanceInvoiceItem::class);
    }
}

<?php

namespace App\Models;

use App\Services\CodeGenerator;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->code)) {
                $model->code = app(CodeGenerator::class)->generate(
                    $model,
                    'code',
                    'STR',
                );
            }
        });
    }


    protected $fillable = [
        'code', 'name', 'location', 'address', 'manager_id', 'status', 'notes',
    ];

    public function distributions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Distribution::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function movementsFrom(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'from_store_id');
    }

    public function movementsTo(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'to_store_id');
    }
    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }
}

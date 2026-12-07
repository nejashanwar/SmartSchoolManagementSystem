<?php

namespace App\Models;

use App\Services\CodeGenerator;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->sku)) {
                $model->sku = app(CodeGenerator::class)->generate(
                    $model,
                    'sku',
                    'ITM',
                );
            }
        });
    }


    protected $fillable = [
        'sku',
        'name',
        'inventory_category_id',
        'measurement_unit_id',
        'item_type',
        'reorder_level',
        'track_expiry',
        'track_serial',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'reorder_level' => 'decimal:3',
            'track_expiry' => 'boolean',
            'track_serial' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function distributionItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DistributionItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }

    public function measurementUnit(): BelongsTo
    {
        return $this->belongsTo(MeasurementUnit::class);
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}

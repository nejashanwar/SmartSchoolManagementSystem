<?php

namespace App\Models;

use App\Services\CodeGenerator;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryCategory extends Model
{

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->code)) {
                $model->code = app(CodeGenerator::class)->generate(
                    $model,
                    'code',
                    'CAT',
                );
            }
        });
    }


    protected $fillable = [
        'code', 'name', 'parent_id', 'description', 'is_active',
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

    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}

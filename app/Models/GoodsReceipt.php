<?php

namespace App\Models;

use App\Services\CodeGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_RECEIVED = 'received';

    public const INSPECTION_PENDING = 'pending';
    public const INSPECTION_PASSED = 'passed';
    public const INSPECTION_PARTIAL = 'partial';
    public const INSPECTION_REJECTED = 'rejected';

    protected $fillable = [
        'receipt_number',
        'purchase_order_id',
        'supplier_id',
        'store_id',
        'receipt_date',
        'delivery_note_number',
        'inspection_status',
        'inspection_notes',
        'notes',
        'status',
        'created_by',
        'received_by',
        'confirmed_by',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->receipt_number)) {
                $model->receipt_number = app(CodeGenerator::class)->generate(
                    $model,
                    'receipt_number',
                    'GR',
                );
            }
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}

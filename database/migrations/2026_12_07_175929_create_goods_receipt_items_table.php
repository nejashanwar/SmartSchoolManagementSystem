<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipt_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('goods_receipt_id')
                ->constrained('goods_receipts')
                ->cascadeOnDelete();

            $table->foreignId('purchase_order_item_id')
                ->constrained('purchase_order_items')
                ->restrictOnDelete();

            $table->foreignId('inventory_item_id')
                ->nullable()
                ->constrained('inventory_items')
                ->nullOnDelete();

            // Historical snapshots from the Purchase Order item.
            $table->string('item_name', 180);
            $table->string('unit_name', 60);

            $table->decimal('ordered_quantity', 14, 3);
            $table->decimal('previously_received_quantity', 14, 3)->default(0);
            $table->decimal('received_quantity', 14, 3);
            $table->decimal('damaged_quantity', 14, 3)->default(0);

            $table->decimal('unit_cost', 14, 2)->default(0);

            $table->string('condition', 30)->default('good');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['goods_receipt_id', 'purchase_order_item_id'],
                'goods_receipt_item_unique'
            );

            $table->index('inventory_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_invoice_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('supplier_invoice_id')
                ->constrained('supplier_invoices')
                ->cascadeOnDelete();

            $table->foreignId('goods_receipt_item_id')
                ->constrained('goods_receipt_items')
                ->restrictOnDelete();

            // Snapshot of the accepted Goods Receipt item.
            $table->string('item_name', 180);
            $table->string('unit_name', 60);

            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['supplier_invoice_id', 'goods_receipt_item_id'],
                'supplier_invoice_receipt_item_idx'
            );

            $table->index('goods_receipt_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_invoice_items');
    }
};

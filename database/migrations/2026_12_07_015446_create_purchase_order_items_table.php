<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();

            $table->foreignId('purchase_request_item_id')
                ->constrained('purchase_request_items')
                ->restrictOnDelete();

            $table->foreignId('inventory_item_id')
                ->nullable()
                ->constrained('inventory_items')
                ->nullOnDelete();

            $table->foreignId('measurement_unit_id')
                ->constrained('measurement_units')
                ->restrictOnDelete();

            // Historical snapshots from the approved purchase request.
            $table->string('item_name', 180);
            $table->string('unit_name', 60);

            $table->decimal('quantity', 14, 3);
            $table->decimal('quantity_received', 14, 3)->default(0);

            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('tax_rate', 7, 3)->default(0);

            $table->decimal('line_subtotal', 14, 2)->default(0);
            $table->decimal('line_tax', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['purchase_request_item_id', 'purchase_order_id'],
                'po_items_request_item_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};

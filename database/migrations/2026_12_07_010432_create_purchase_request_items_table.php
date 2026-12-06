<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_request_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_request_id')
                ->constrained('purchase_requests')
                ->cascadeOnDelete();

            // Nullable so a request can include an item not yet registered
            // in the inventory catalogue.
            $table->foreignId('inventory_item_id')
                ->nullable()
                ->constrained('inventory_items')
                ->nullOnDelete();

            // Snapshots preserve the description entered at request time.
            $table->string('item_name', 180);

            $table->foreignId('measurement_unit_id')
                ->constrained('measurement_units')
                ->restrictOnDelete();

            $table->string('unit_name', 60);
            $table->decimal('quantity', 14, 3);
            $table->decimal('estimated_unit_cost', 14, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['purchase_request_id', 'inventory_item_id'], 'pr_items_request_item_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_items');
    }
};

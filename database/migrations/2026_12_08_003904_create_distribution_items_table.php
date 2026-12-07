<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribution_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('distribution_id')
                ->constrained('distributions')
                ->restrictOnDelete();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();

            // Historical snapshots at issue time.
            $table->string('item_name', 200);
            $table->string('item_sku', 80);
            $table->string('unit_name', 80);

            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2)->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['distribution_id', 'inventory_item_id']);
            $table->index('inventory_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribution_items');
    }
};

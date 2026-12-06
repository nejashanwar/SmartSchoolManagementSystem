<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('store_id')
                ->constrained('stores')->restrictOnDelete();
            $table->decimal('quantity_on_hand', 14, 3)->default(0);
            $table->timestamps();
            $table->unique(['inventory_item_id', 'store_id'], 'stock_balance_item_store_unique');
            $table->index('quantity_on_hand');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_balances');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')->restrictOnDelete();
            $table->string('movement_type', 30)->index();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->foreignId('from_store_id')->nullable()
                ->constrained('stores')->restrictOnDelete();
            $table->foreignId('to_store_id')->nullable()
                ->constrained('stores')->restrictOnDelete();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('performed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['reference_type', 'reference_id'], 'stock_movement_reference_index');
            $table->index(['inventory_item_id', 'occurred_at'], 'stock_movement_item_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};

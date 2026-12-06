<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 60)->unique();
            $table->string('name', 180);
            $table->foreignId('inventory_category_id')
                ->constrained('inventory_categories')->restrictOnDelete();
            $table->foreignId('measurement_unit_id')
                ->constrained('measurement_units')->restrictOnDelete();
            $table->string('item_type', 30)->default('consumable')->index();
            $table->decimal('reorder_level', 14, 3)->default(0);
            $table->boolean('track_expiry')->default(false);
            $table->boolean('track_serial')->default(false);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['inventory_category_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};

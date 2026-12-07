<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_return_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('stock_return_id')
                ->constrained('stock_returns')
                ->restrictOnDelete();

            $table->foreignId('distribution_item_id')
                ->constrained('distribution_items')
                ->restrictOnDelete();

            $table->decimal('quantity', 14, 3);

            // good: returned to usable stock
            // damaged: recorded, but not added to usable stock
            $table->string('condition', 20)->index();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['distribution_item_id', 'condition']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_return_items');
    }
};

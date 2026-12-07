<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_returns', function (Blueprint $table): void {
            $table->id();

            $table->string('return_number', 40)->unique();

            $table->foreignId('distribution_id')
                ->constrained('distributions')
                ->restrictOnDelete();

            $table->dateTime('returned_at')->index();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            // A return event is retained permanently in the history.
            $table->timestamps();

            $table->index(['distribution_id', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_returns');
    }
};

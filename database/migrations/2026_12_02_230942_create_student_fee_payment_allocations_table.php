<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_fee_payment_allocations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('fee_payment_id')
                ->constrained('fee_payments')
                ->restrictOnDelete();

            $table->string('component', 20);

            $table->decimal('amount', 10, 2);

            $table->timestamps();

            $table->unique(
                ['fee_payment_id', 'component'],
                'payment_component_allocation_unique'
            );

            $table->index('component');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fee_payment_allocations');
    }
};

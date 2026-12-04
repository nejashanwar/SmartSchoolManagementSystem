<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_fee_credits', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('student_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('source_payment_id')
                ->unique('student_credit_source_payment_unique')
                ->constrained('fee_payments')
                ->restrictOnDelete();

            // Original credit generated from an overpayment.
            $table->decimal('amount', 10, 2);

            // Credit remaining after monthly invoice deductions.
            $table->decimal('remaining_amount', 10, 2);

            $table->timestamps();

            $table->index(
                ['student_id', 'remaining_amount'],
                'student_credit_balance_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fee_credits');
    }
};
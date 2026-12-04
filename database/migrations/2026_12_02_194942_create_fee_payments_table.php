<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_payments', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('student_fee_invoice_id')
                ->constrained('student_fee_invoices')
                ->restrictOnDelete();

            $table->string('receipt_number', 40)->unique();

            $table->decimal('amount', 10, 2);

            $table->string('payment_method', 30);

            $table->string('transaction_reference', 100)->nullable();

            $table->timestamp('paid_at');

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('paid_at');
            $table->index('payment_method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
    }
};

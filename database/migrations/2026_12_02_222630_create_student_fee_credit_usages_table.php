<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_fee_credit_usages', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('student_fee_credit_id')
                ->constrained('student_fee_credits')
                ->restrictOnDelete();

            $table->foreignId('student_fee_invoice_id')
                ->constrained('student_fee_invoices')
                ->restrictOnDelete();

            // Amount of credit used on this invoice.
            $table->decimal('amount', 10, 2);

            $table->timestamp('applied_at');

            $table->timestamps();

            // One credit record can be applied to an invoice only once.
            $table->unique(
                ['student_fee_credit_id', 'student_fee_invoice_id'],
                'credit_invoice_usage_unique'
            );

            $table->index('student_fee_invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fee_credit_usages');
    }
};

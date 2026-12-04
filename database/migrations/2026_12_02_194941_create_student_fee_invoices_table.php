<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_fee_invoices', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('student_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('academic_year_id')
                ->constrained()
                ->restrictOnDelete();

            // Grade used to calculate this invoice.
            // Preserves the student's fee grade for historical records.
            $table->foreignId('grade_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('grade_monthly_fee_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // First day of the billed month.
            $table->date('billing_month');

            // Annual registration fee included in this invoice.
            $table->decimal('registration_fee_amount', 10, 2)->default(0);

            // Original monthly fee before credit.
            $table->decimal('fee_amount', 10, 2);

            // Credit automatically deducted from this invoice.
            $table->decimal('credit_applied', 10, 2)->default(0);

            // Amount payable after credit deduction.
            $table->decimal('payable_amount', 10, 2);

            // Payment status: unpaid, partial, or paid.
            $table->string('status', 20)->default('unpaid')->index();

            $table->date('due_date')->nullable();

            $table->timestamps();

            $table->unique(
                ['student_id', 'billing_month'],
                'student_month_invoice_unique'
            );

            $table->index(
                ['academic_year_id', 'billing_month'],
                'invoice_year_month_index'
            );

            $table->index(
                ['grade_id', 'billing_month'],
                'invoice_grade_month_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fee_invoices');
    }
};

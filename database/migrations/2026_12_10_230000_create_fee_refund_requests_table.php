<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_refund_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 50)->unique();

            $table->string('refund_type', 30);
            $table->foreignId('fee_payment_id')
                ->nullable()
                ->constrained('fee_payments')
                ->restrictOnDelete();

            $table->foreignId('student_fee_credit_id')
                ->nullable()
                ->constrained('student_fee_credits')
                ->restrictOnDelete();

            $table->decimal('amount', 10, 2);
            $table->decimal('monthly_amount', 10, 2)->default(0);
            $table->decimal('registration_amount', 10, 2)->default(0);

            $table->text('reason');
            $table->string('status', 30)->default('pending_approval');

            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();

            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('transaction_reference', 100)->nullable();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['status', 'refund_type']);
            $table->index(['fee_payment_id', 'status']);
            $table->index(['student_fee_credit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_refund_requests');
    }
};

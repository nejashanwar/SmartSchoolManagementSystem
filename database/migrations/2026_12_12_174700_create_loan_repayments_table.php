<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loan_repayments', function (Blueprint $table): void {
            $table->id();
            $table->string('repayment_number', 50)->unique();
            $table->foreignId('loan_id')
                ->constrained('loans')->restrictOnDelete();
            $table->date('repayment_date');
            $table->decimal('principal_amount', 14, 2);
            $table->decimal('interest_amount', 14, 2)->default(0);
            $table->decimal('other_charges', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2);
            $table->foreignId('cash_account_id')
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('interest_account_id')->nullable()
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('reference_number', 100)->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->foreignId('journal_entry_id')->nullable()->unique()
                ->constrained('journal_entries')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['loan_id', 'repayment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table): void {
            $table->id();
            $table->string('loan_number', 50)->unique();
            $table->string('lender_name', 180);
            $table->string('agreement_reference', 100)->nullable();
            $table->decimal('principal_amount', 14, 2);
            $table->string('interest_type', 20)->default('none');
            $table->decimal('interest_rate', 8, 4)->default(0);
            $table->string('interest_method', 30)->nullable();
            $table->date('agreement_date');
            $table->date('first_repayment_date')->nullable();
            $table->date('maturity_date')->nullable();
            $table->foreignId('liability_account_id')
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['lender_name', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};

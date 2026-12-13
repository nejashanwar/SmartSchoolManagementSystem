<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('finance_revenues', function (Blueprint $table): void {
            $table->id();
            $table->string('revenue_number', 50)->unique();
            $table->string('category', 40)->index();
            $table->string('description', 500);
            $table->string('payer_name', 180)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->date('revenue_date');
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 40);
            $table->foreignId('cash_account_id')
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('revenue_account_id')
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('cost_center_id')->nullable()
                ->constrained('cost_centers')->restrictOnDelete();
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

            $table->index(['category', 'revenue_date']);
            $table->index(['status', 'revenue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_revenues');
    }
};

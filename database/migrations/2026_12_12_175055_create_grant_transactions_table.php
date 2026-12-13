<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('grant_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_number', 50)->unique();

            $table->foreignId('grant_id')
                ->constrained('grants')
                ->restrictOnDelete();

            // receipt: grant money received
            // recognition: deferred grant liability released to income
            $table->string('transaction_type', 30)->index();
            $table->date('transaction_date');
            $table->decimal('amount', 14, 2);

            // Receipt uses cash account; recognition does not.
            $table->foreignId('cash_account_id')->nullable()
                ->constrained('chart_of_accounts')->restrictOnDelete();

            $table->foreignId('income_account_id')->nullable()
                ->constrained('chart_of_accounts')->restrictOnDelete();

            $table->foreignId('deferred_account_id')->nullable()
                ->constrained('chart_of_accounts')->restrictOnDelete();

            $table->string('reference_number', 100)->nullable();
            $table->text('description')->nullable();

            $table->string('status', 30)->default('draft')->index();

            $table->foreignId('journal_entry_id')->nullable()->unique()
                ->constrained('journal_entries')->restrictOnDelete();

            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->foreignId('confirmed_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['grant_id', 'transaction_date']);
            $table->index(['transaction_type', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grant_transactions');
    }
};

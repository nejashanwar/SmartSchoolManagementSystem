<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('grants', function (Blueprint $table): void {
            $table->id();
            $table->string('grant_number', 50)->unique();
            $table->string('grantor_name', 180);
            $table->string('title', 200);
            $table->string('grant_type', 30)->index();
            $table->text('conditions')->nullable();
            $table->decimal('approved_amount', 14, 2);
            $table->decimal('received_amount', 14, 2)->default(0);
            $table->decimal('recognized_amount', 14, 2)->default(0);
            $table->date('agreement_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->foreignId('cash_account_id')->nullable()
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('income_account_id')->nullable()
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('deferred_account_id')->nullable()
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('cost_center_id')->nullable()
                ->constrained('cost_centers')->restrictOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['grantor_name', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grants');
    }
};

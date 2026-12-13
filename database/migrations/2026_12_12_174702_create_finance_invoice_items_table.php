<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('finance_invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finance_invoice_id')
                ->constrained('finance_invoices')->restrictOnDelete();
            $table->string('description', 300);
            $table->decimal('quantity', 12, 3)->default(1);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->foreignId('revenue_account_id')
                ->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('cost_center_id')->nullable()
                ->constrained('cost_centers')->restrictOnDelete();
            $table->unsignedInteger('line_number')->default(1);
            $table->timestamps();

            $table->index(['finance_invoice_id', 'line_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_invoice_items');
    }
};

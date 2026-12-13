<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('finance_payment_allocations')) {
            Schema::table('finance_payment_allocations', function (Blueprint $table): void {
                $table->index(
                    ['finance_invoice_id', 'allocated_at'],
                    'fpa_invoice_allocated_idx'
                );
            });

            return;
        }

        Schema::create('finance_payment_allocations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('finance_payment_id')
                ->constrained('finance_payments')
                ->restrictOnDelete();

            $table->foreignId('finance_invoice_id')
                ->constrained('finance_invoices')
                ->restrictOnDelete();

            $table->decimal('amount', 14, 2);
            $table->date('allocated_at');
            $table->timestamps();

            $table->unique(
                ['finance_payment_id', 'finance_invoice_id'],
                'finance_payment_invoice_allocation_unique'
            );

            $table->index(
                ['finance_invoice_id', 'allocated_at'],
                'fpa_invoice_allocated_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_payment_allocations');
    }
};

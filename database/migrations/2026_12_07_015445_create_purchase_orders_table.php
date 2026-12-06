<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();

            $table->string('po_number', 40)->unique();

            $table->foreignId('purchase_request_id')
                ->constrained('purchase_requests')
                ->restrictOnDelete();

            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            $table->foreignId('ordered_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('order_date');
            $table->date('expected_delivery_date')->nullable();

            $table->string('status', 30)->default('draft')->index();

            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);

            $table->text('delivery_address')->nullable();
            $table->text('delivery_instructions')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('notes')->nullable();

            $table->timestamp('ordered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(
                ['purchase_request_id', 'supplier_id', 'status'],
                'po_request_supplier_status_idx'
            );

            $table->index(
                ['order_date', 'status'],
                'po_order_date_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};

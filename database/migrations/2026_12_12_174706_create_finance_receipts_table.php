<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('finance_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_number', 50)->unique();
            $table->foreignId('finance_payment_id')->unique()
                ->constrained('finance_payments')->restrictOnDelete();
            $table->date('receipt_date');
            $table->string('received_from', 180)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('issued_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_receipts');
    }
};

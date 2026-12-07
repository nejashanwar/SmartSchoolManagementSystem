<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_transfers', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('asset_id')
                ->constrained('assets')->restrictOnDelete();

            $table->foreignId('from_store_id')
                ->nullable()->constrained('stores')->nullOnDelete();

            $table->foreignId('to_store_id')
                ->constrained('stores')->restrictOnDelete();

            $table->foreignId('transferred_by')
                ->constrained('users')->restrictOnDelete();

            $table->foreignId('received_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('transferred_at');
            $table->dateTime('received_at')->nullable();

            $table->string('status', 20)->default('pending')->index();
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_transfers');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_assignments', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('asset_id')
                ->constrained('assets')->restrictOnDelete();

            $table->foreignId('assigned_to')
                ->constrained('users')->restrictOnDelete();

            $table->foreignId('assigned_by')
                ->constrained('users')->restrictOnDelete();

            $table->foreignId('received_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->dateTime('assigned_at');
            $table->dateTime('returned_at')->nullable();

            $table->string('condition_out', 30)->default('good');
            $table->string('condition_in', 30)->nullable();

            $table->string('status', 20)->default('active')->index();
            $table->text('assignment_notes')->nullable();
            $table->text('return_notes')->nullable();

            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->index(['assigned_to', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};

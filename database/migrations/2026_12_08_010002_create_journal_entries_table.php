<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('entry_number', 30)->unique();

            $table->foreignId('fiscal_year_id')
                ->constrained('fiscal_years')
                ->restrictOnDelete();

            $table->date('entry_date')->index();
            $table->string('description', 500);
            $table->string('reference', 100)->nullable();

            // Used later for automatic journals from fees, procurement, etc.
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();

            $table->string('status', 20)->default('draft')->index();

            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('posted_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('posted_at')->nullable();

            // A reversal is a new journal entry linked to the original.
            $table->foreignId('reversal_of_id')->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->text('reversal_reason')->nullable();

            $table->timestamps();

            $table->index(['fiscal_year_id', 'entry_date', 'status']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};

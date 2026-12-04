<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_monthly_fees', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('grade_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('academic_year_id')
                ->constrained()
                ->restrictOnDelete();

            $table->decimal('monthly_amount', 10, 2);

            $table->date('effective_from');
            $table->date('effective_until')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['grade_id', 'academic_year_id', 'effective_from'],
                'grade_fee_effective_unique'
            );

            $table->index(
                ['academic_year_id', 'grade_id', 'effective_from'],
                'grade_fee_lookup_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_monthly_fees');
    }
};

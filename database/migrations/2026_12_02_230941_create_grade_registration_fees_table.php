<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_registration_fees', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('grade_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('academic_year_id')
                ->constrained()
                ->restrictOnDelete();

            $table->decimal('amount', 10, 2);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['grade_id', 'academic_year_id'],
                'grade_registration_fee_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_registration_fees');
    }
};

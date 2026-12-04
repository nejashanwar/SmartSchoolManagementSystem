<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_academic_enrollments', function (Blueprint $table) {
            $table->foreignId('annual_result_id')
                ->nullable()
                ->constrained('results')
                ->restrictOnDelete();

            $table->decimal('annual_result_percentage', 5, 2)->nullable();

            $table->string('annual_result_status', 16)->nullable();

            $table->foreignId('next_grade_id')
                ->nullable()
                ->constrained('grades')
                ->restrictOnDelete();

            $table->timestamp('outcome_processed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('student_academic_enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('annual_result_id');
            $table->dropConstrainedForeignId('next_grade_id');

            $table->dropColumn([
                'annual_result_percentage',
                'annual_result_status',
                'outcome_processed_at',
            ]);
        });
    }
};

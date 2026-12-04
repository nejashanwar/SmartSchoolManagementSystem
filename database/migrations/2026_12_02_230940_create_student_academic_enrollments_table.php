<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_academic_enrollments', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('student_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('academic_year_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('grade_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('section_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->string('status', 30)->default('pending')->index();

            $table->timestamp('requested_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['student_id', 'academic_year_id'],
                'student_academic_enrollment_unique'
            );

            $table->index(
                ['academic_year_id', 'status'],
                'enrollment_year_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_academic_enrollments');
    }
};

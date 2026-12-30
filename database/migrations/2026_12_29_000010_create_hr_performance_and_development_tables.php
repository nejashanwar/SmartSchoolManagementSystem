<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_performance_criteria', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('name', 140);
            $table->string('category', 48)->index();
            $table->text('description')->nullable();
            $table->decimal('weight', 8, 3)->default(1);
            $table->decimal('maximum_score', 8, 2)->default(5);
            $table->foreignId('department_id')->nullable()->constrained('hr_departments')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('hr_positions')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['department_id', 'position_id', 'is_active'], 'hr_performance_criteria_scope_idx');
        });

        Schema::create('hr_performance_reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('review_number', 48)->unique();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->date('period_starts_on');
            $table->date('period_ends_on');
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->date('review_date')->nullable();
            $table->decimal('total_score', 10, 4)->default(0);
            $table->decimal('maximum_score', 10, 4)->default(0);
            $table->decimal('percentage_score', 7, 3)->default(0);
            $table->text('comments')->nullable();
            $table->text('strengths')->nullable();
            $table->text('improvement_areas')->nullable();
            $table->text('recommendations')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('employee_feedback')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'period_starts_on', 'period_ends_on'], 'hr_performance_review_period_idx');
            $table->index(['reviewer_id', 'status']);
        });

        Schema::create('hr_performance_review_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('performance_review_id')->constrained('hr_performance_reviews')->cascadeOnDelete();
            $table->foreignId('performance_criterion_id')->nullable()->constrained('hr_performance_criteria')->nullOnDelete();
            $table->json('criterion_snapshot');
            $table->decimal('score', 8, 2);
            $table->decimal('maximum_score', 8, 2);
            $table->decimal('weight', 8, 3);
            $table->decimal('weighted_score', 10, 4);
            $table->text('comments')->nullable();
            $table->timestamps();
            $table->unique(['performance_review_id', 'performance_criterion_id'], 'hr_performance_review_criterion_unique');
        });

        Schema::create('hr_training_programs', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('provider', 180)->nullable();
            $table->string('trainer', 180)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('venue', 180)->nullable();
            $table->decimal('budget', 14, 2)->default(0);
            $table->char('currency', 3)->default('ETB');
            $table->json('objectives')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('status', 24)->default('planned')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['starts_on', 'ends_on']);
        });

        Schema::create('hr_employee_trainings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('training_program_id')->constrained('hr_training_programs')->restrictOnDelete();
            $table->date('registered_on');
            $table->boolean('attended')->default(false);
            $table->string('completion_status', 24)->default('registered')->index();
            $table->decimal('assessment_result', 8, 2)->nullable();
            $table->string('certificate_path', 500)->nullable();
            $table->string('certificate_name', 180)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'training_program_id'], 'hr_employee_training_unique');
            $table->index(['employee_id', 'completion_status']);
        });

        Schema::create('hr_development_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('performance_review_id')->nullable()->constrained('hr_performance_reviews')->nullOnDelete();
            $table->string('objective', 220);
            $table->json('required_skills')->nullable();
            $table->text('training_recommendations')->nullable();
            $table->date('target_date')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->string('status', 24)->default('planned')->index();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('progress_notes')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'target_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_development_plans');
        Schema::dropIfExists('hr_employee_trainings');
        Schema::dropIfExists('hr_training_programs');
        Schema::dropIfExists('hr_performance_review_items');
        Schema::dropIfExists('hr_performance_reviews');
        Schema::dropIfExists('hr_performance_criteria');
    }
};

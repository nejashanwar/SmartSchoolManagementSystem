<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_vacancies', function (Blueprint $table): void {
            $table->id();
            $table->string('vacancy_number', 40)->unique();
            $table->string('title', 160);
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('hr_positions')->restrictOnDelete();
            $table->unsignedSmallInteger('employees_required')->default(1);
            $table->text('job_description');
            $table->text('qualification_requirements')->nullable();
            $table->text('experience_requirements')->nullable();
            $table->string('employment_type', 32);
            $table->date('opens_on');
            $table->date('closes_on');
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'closes_on'], 'hr_vac_status_close_idx');
        });

        Schema::create('hr_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('application_number', 40)->unique();
            $table->foreignId('vacancy_id')->constrained('hr_vacancies')->restrictOnDelete();
            $table->string('applicant_name', 240);
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable()->index();
            $table->text('qualification')->nullable();
            $table->unsignedSmallInteger('experience_years')->nullable();
            $table->text('experience_details')->nullable();
            $table->date('application_date');
            $table->string('status', 32)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->foreignId('hired_employee_id')->nullable()->unique()->constrained('hr_employees')->restrictOnDelete();
            $table->timestamps();
            $table->index(['vacancy_id', 'status'], 'hr_app_vac_status_idx');
        });

        Schema::create('hr_application_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('hr_applications')->restrictOnDelete();
            $table->string('document_type', 60);
            $table->string('title', 180);
            $table->string('file_path', 500);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['application_id', 'document_type'], 'hr_app_doc_type_idx');
        });

        Schema::create('hr_interviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('hr_applications')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('location', 180)->nullable();
            $table->string('status', 24)->default('scheduled')->index();
            $table->string('final_recommendation', 32)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['application_id', 'starts_at'], 'hr_interview_app_date_idx');
        });

        Schema::create('hr_interview_panel', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('interview_id')->constrained('hr_interviews')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['interview_id', 'user_id'], 'hr_interview_panel_unique');
        });

        Schema::create('hr_interview_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('interview_id')->constrained('hr_interviews')->restrictOnDelete();
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('notes')->nullable();
            $table->string('recommendation', 32)->nullable();
            $table->timestamps();
            $table->unique(['interview_id', 'evaluator_id'], 'hr_interview_eval_unique');
        });

        Schema::create('hr_contracts', function (Blueprint $table): void {
            $table->id();
            $table->string('contract_number', 40)->unique();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->string('contract_type', 32);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->longText('salary_terms')->nullable();
            $table->unsignedSmallInteger('working_hours_per_week')->nullable();
            $table->text('benefits')->nullable();
            $table->unsignedSmallInteger('probation_period_days')->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('previous_contract_id')->nullable()->constrained('hr_contracts')->restrictOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'status'], 'hr_contract_emp_status_idx');
            $table->index(['status', 'ends_on'], 'hr_contract_status_end_idx');
        });

        Schema::create('hr_contract_renewals', function (Blueprint $table): void {
            $table->id();
            $table->string('renewal_number', 40)->unique();
            $table->foreignId('contract_id')->constrained('hr_contracts')->restrictOnDelete();
            $table->foreignId('replacement_contract_id')->nullable()->unique()->constrained('hr_contracts')->restrictOnDelete();
            $table->date('proposed_starts_on');
            $table->date('proposed_ends_on')->nullable();
            $table->string('contract_type', 32);
            $table->longText('salary_terms')->nullable();
            $table->unsignedSmallInteger('working_hours_per_week')->nullable();
            $table->text('benefits')->nullable();
            $table->unsignedSmallInteger('probation_period_days')->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 32)->default('pending_approval')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
            $table->index(['contract_id', 'status'], 'hr_renewal_contract_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_contract_renewals');
        Schema::dropIfExists('hr_contracts');
        Schema::dropIfExists('hr_interview_evaluations');
        Schema::dropIfExists('hr_interview_panel');
        Schema::dropIfExists('hr_interviews');
        Schema::dropIfExists('hr_application_documents');
        Schema::dropIfExists('hr_applications');
        Schema::dropIfExists('hr_vacancies');
    }
};

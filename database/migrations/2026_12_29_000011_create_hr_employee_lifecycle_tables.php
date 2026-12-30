<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_promotions', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_number', 48)->unique();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('previous_position_id')->constrained('hr_positions')->restrictOnDelete();
            $table->foreignId('new_position_id')->constrained('hr_positions')->restrictOnDelete();
            $table->string('previous_salary_reference', 80)->nullable();
            $table->string('new_salary_reference', 80)->nullable();
            $table->date('effective_date');
            $table->text('reason');
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('effective_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('became_effective_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'effective_date']);
        });

        Schema::create('hr_transfers', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_number', 48)->unique();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('previous_department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('new_department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('previous_position_id')->constrained('hr_positions')->restrictOnDelete();
            $table->foreignId('new_position_id')->constrained('hr_positions')->restrictOnDelete();
            $table->date('effective_date');
            $table->text('reason');
            $table->string('status', 24)->default('draft')->index();
            $table->boolean('budget_review_required')->default(false);
            $table->boolean('budget_review_approved')->default(false);
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('effective_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('became_effective_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'effective_date']);
        });

        Schema::create('hr_disciplinary_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('case_number', 48)->unique();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->date('incident_date');
            $table->text('incident_description');
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->text('investigation_details')->nullable();
            $table->text('employee_response')->nullable();
            $table->text('decision')->nullable();
            $table->string('action_taken', 32)->nullable();
            $table->date('review_date')->nullable();
            $table->string('status', 32)->default('reported')->index();
            $table->foreignId('assigned_investigator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'incident_date']);
        });

        Schema::create('hr_disciplinary_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('disciplinary_case_id')->constrained('hr_disciplinary_cases')->restrictOnDelete();
            $table->string('action_type', 32);
            $table->text('details')->nullable();
            $table->date('effective_date')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hr_separations', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_number', 48)->unique();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->string('separation_type', 32);
            $table->date('notice_date')->nullable();
            $table->date('last_working_date');
            $table->text('reason');
            $table->text('exit_interview')->nullable();
            $table->text('supporting_document_notes')->nullable();
            $table->string('status', 32)->default('submitted')->index();
            $table->decimal('outstanding_salary', 14, 2)->default(0);
            $table->decimal('approved_unpaid_salary', 14, 2)->default(0);
            $table->decimal('approved_deductions', 14, 2)->default(0);
            $table->decimal('loan_balances', 14, 2)->default(0);
            $table->decimal('other_liabilities', 14, 2)->default(0);
            $table->decimal('final_payment', 14, 2)->default(0);
            $table->char('currency', 3)->default('ETB');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('settlement_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('settlement_approved_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'last_working_date']);
        });

        Schema::create('hr_employee_clearances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('separation_id')->constrained('hr_separations')->restrictOnDelete();
            $table->string('clearance_type', 32);
            $table->string('status', 24)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->foreignId('cleared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cleared_at')->nullable();
            $table->timestamps();
            $table->unique(['separation_id', 'clearance_type']);
        });

        Schema::create('hr_separation_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('separation_id')->constrained('hr_separations')->restrictOnDelete();
            $table->string('reference_number', 100)->unique();
            $table->date('payment_date');
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->string('status', 24)->default('confirmed')->index();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['separation_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_separation_payments');
        Schema::dropIfExists('hr_employee_clearances');
        Schema::dropIfExists('hr_separations');
        Schema::dropIfExists('hr_disciplinary_actions');
        Schema::dropIfExists('hr_disciplinary_cases');
        Schema::dropIfExists('hr_transfers');
        Schema::dropIfExists('hr_promotions');
    }
};

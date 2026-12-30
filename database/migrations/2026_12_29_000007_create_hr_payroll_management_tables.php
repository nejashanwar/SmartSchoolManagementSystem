<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_salary_grades', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('hr_salary_components', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 140);
            $table->string('component_type', 32)->index();
            $table->string('calculation_type', 24)->default('fixed');
            $table->string('frequency', 24)->default('recurring');
            $table->decimal('default_amount', 14, 2)->default(0);
            $table->decimal('percentage_rate', 8, 4)->nullable();
            $table->string('calculation_basis', 40)->nullable();
            $table->json('formula_config')->nullable();
            $table->unsignedInteger('formula_version')->default(1);
            $table->string('status', 24)->default('draft')->index();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->boolean('requires_approval')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['component_type', 'is_active']);
        });

        Schema::create('hr_salary_structures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('salary_grade_id')->nullable()->constrained('hr_salary_grades')->nullOnDelete();
            $table->decimal('basic_salary', 14, 2);
            $table->char('currency', 3)->default('ETB');
            $table->string('payment_frequency', 24)->default('monthly');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'effective_from', 'effective_to'], 'hr_salary_structure_effective_idx');
        });

        Schema::create('hr_employee_salary_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('salary_structure_id')->constrained('hr_salary_structures')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained('hr_salary_components')->restrictOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('percentage_rate', 8, 4)->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['salary_structure_id', 'salary_component_id'], 'hr_emp_salary_component_unique');
        });

        Schema::create('hr_payroll_periods', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('payment_due_on')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['starts_on', 'ends_on']);
        });

        Schema::create('hr_payroll_budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_period_id')->unique()->constrained('hr_payroll_periods')->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $table->decimal('total_budget', 16, 2);
            $table->char('currency', 3)->default('ETB');
            $table->string('budget_basis', 32)->default('gross_salary');
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_department_payroll_budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_budget_id')->constrained('hr_payroll_budgets')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->decimal('allocated_amount', 16, 2);
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['payroll_budget_id', 'department_id'], 'hr_dept_payroll_budget_unique');
        });

        Schema::create('hr_employee_salary_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('hr_payroll_periods')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('hr_positions')->restrictOnDelete();
            $table->foreignId('salary_structure_id')->constrained('hr_salary_structures')->restrictOnDelete();
            $table->decimal('basic_salary', 14, 2);
            $table->decimal('estimated_earnings', 14, 2)->default(0);
            $table->decimal('estimated_deductions', 14, 2)->default(0);
            $table->decimal('estimated_employer_cost', 14, 2)->default(0);
            $table->decimal('estimated_net_salary', 14, 2)->default(0);
            $table->decimal('budget_cost_amount', 14, 2)->default(0);
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['payroll_period_id', 'employee_id'], 'hr_employee_payroll_allocation_unique');
            $table->index(['department_id', 'payroll_period_id', 'status'], 'hr_dept_period_allocation_idx');
        });

        Schema::create('hr_payroll_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_period_id')->unique()->constrained('hr_payroll_periods')->restrictOnDelete();
            $table->string('run_number', 48)->unique();
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedInteger('employee_count')->default(0);
            $table->decimal('gross_total', 16, 2)->default(0);
            $table->decimal('deduction_total', 16, 2)->default(0);
            $table->decimal('employer_cost_total', 16, 2)->default(0);
            $table->decimal('net_total', 16, 2)->default(0);
            $table->json('calculation_summary')->nullable();
            $table->unsignedInteger('formula_version')->default(1);
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('journal_entries')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_payroll_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('salary_structure_id')->constrained('hr_salary_structures')->restrictOnDelete();
            $table->json('employee_snapshot');
            $table->json('salary_structure_snapshot');
            $table->decimal('basic_salary', 14, 2);
            $table->decimal('gross_salary', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('employer_cost', 14, 2)->default(0);
            $table->decimal('net_salary', 14, 2)->default(0);
            $table->unsignedInteger('formula_version')->default(1);
            $table->json('calculation_breakdown');
            $table->string('payment_status', 24)->default('not_yet_paid')->index();
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id'], 'hr_payroll_item_employee_unique');
            $table->index(['department_id', 'payroll_run_id']);
        });

        Schema::create('hr_payroll_item_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained('hr_payroll_items')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->nullable()->constrained('hr_salary_components')->nullOnDelete();
            $table->string('component_code', 50);
            $table->string('component_name', 140);
            $table->string('component_type', 32);
            $table->string('calculation_type', 24);
            $table->decimal('basis_amount', 14, 2)->default(0);
            $table->decimal('rate', 10, 4)->nullable();
            $table->decimal('amount', 14, 2);
            $table->unsignedInteger('formula_version')->default(1);
            $table->json('calculation_details')->nullable();
            $table->timestamps();
            $table->index(['payroll_item_id', 'component_type']);
        });

        Schema::create('hr_payroll_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->cascadeOnDelete();
            $table->string('stage', 32);
            $table->string('decision', 24)->default('pending');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->json('snapshot_totals')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['payroll_run_id', 'stage', 'decision']);
        });

        Schema::create('hr_payroll_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained('hr_payroll_items')->restrictOnDelete();
            $table->foreignId('original_payment_id')->nullable()->constrained('hr_payroll_payments')->restrictOnDelete();
            $table->string('reference_number', 100)->unique();
            $table->string('idempotency_key', 100)->unique();
            $table->date('payment_date')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 32);
            $table->string('status', 24)->default('pending')->index();
            $table->string('provider_reference', 120)->nullable();
            $table->text('failure_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->text('reversal_reason')->nullable();
            $table->timestamps();
            $table->index(['payroll_item_id', 'status']);
        });

        Schema::create('hr_payroll_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->restrictOnDelete();
            $table->foreignId('payroll_item_id')->nullable()->constrained('hr_payroll_items')->nullOnDelete();
            $table->string('adjustment_type', 32);
            $table->decimal('amount', 14, 2);
            $table->text('reason');
            $table->string('supporting_document_path', 500)->nullable();
            $table->string('status', 32)->default('submitted')->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hr_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finance_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_payroll_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->decimal('approved_payroll_amount', 16, 2)->default(0);
            $table->decimal('journal_amount', 16, 2)->default(0);
            $table->decimal('payment_amount', 16, 2)->default(0);
            $table->decimal('outstanding_amount', 16, 2)->default(0);
            $table->string('status', 24)->default('pending')->index();
            $table->text('reason')->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
            $table->index(['payroll_run_id', 'status']);
        });

        Schema::create('hr_payroll_account_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('mapping_type', 40)->unique();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('configured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payroll_account_mappings');
        Schema::dropIfExists('hr_payroll_reconciliations');
        Schema::dropIfExists('hr_payroll_adjustments');
        Schema::dropIfExists('hr_payroll_payments');
        Schema::dropIfExists('hr_payroll_approvals');
        Schema::dropIfExists('hr_payroll_item_components');
        Schema::dropIfExists('hr_payroll_items');
        Schema::dropIfExists('hr_payroll_runs');
        Schema::dropIfExists('hr_employee_salary_allocations');
        Schema::dropIfExists('hr_department_payroll_budgets');
        Schema::dropIfExists('hr_payroll_budgets');
        Schema::dropIfExists('hr_payroll_periods');
        Schema::dropIfExists('hr_employee_salary_components');
        Schema::dropIfExists('hr_salary_structures');
        Schema::dropIfExists('hr_salary_components');
        Schema::dropIfExists('hr_salary_grades');
    }
};

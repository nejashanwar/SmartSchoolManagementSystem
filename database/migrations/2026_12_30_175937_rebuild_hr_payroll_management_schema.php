<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        $oldTables = [
            'hr_payroll_reconciliation_items',
            'hr_payroll_reconciliations',
            'hr_payroll_payment_reversals',
            'hr_payroll_payments',
            'hr_payroll_approvals',
            'hr_payroll_item_components',
            'hr_payroll_items',
            'hr_payroll_adjustments',
            'hr_payroll_budget_transfers',
            'hr_employee_salary_allocations',
            'hr_department_payroll_budgets',
            'hr_payroll_budgets',
            'hr_payroll_runs',
            'hr_payroll_inputs',
            'hr_employee_salary_components',
            'hr_employee_salary_structures',
            'hr_salary_structure_components',
            'hr_salary_structure_versions',
            'hr_salary_structures',
            'hr_salary_components',
            'hr_salary_grades',
            'hr_payroll_periods',
            'hr_payroll_account_mappings',
            'hr_payroll_tax_configurations',
            'hr_payroll_pension_configurations',
        ];

        foreach ($oldTables as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();

        Schema::create('hr_salary_grades', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('minimum_salary', 15, 2)->default(0);
            $table->decimal('maximum_salary', 15, 2)->nullable();
            $table->string('currency', 3)->default('ETB');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hr_salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->enum('component_type', ['earning', 'deduction', 'employer_contribution']);
            $table->enum('calculation_type', ['fixed', 'percentage', 'formula', 'one_time']);
            $table->enum('frequency', ['monthly', 'weekly', 'daily', 'one_time'])->default('monthly');
            $table->decimal('default_amount', 15, 2)->default(0);
            $table->decimal('percentage_rate', 8, 4)->nullable();
            $table->string('calculation_basis', 100)->nullable();
            $table->json('formula_config')->nullable();
            $table->unsignedInteger('formula_version')->default(1);
            $table->boolean('is_taxable')->default(false);
            $table->boolean('is_pensionable')->default(false);
            $table->boolean('affects_net_salary')->default(true);
            $table->boolean('requires_approval')->default(false);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->enum('status', ['draft', 'active', 'inactive', 'archived'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['component_type', 'status']);
            $table->index(['effective_from', 'effective_until'], 'hr_ssv_effective_dates_idx');
        });

        Schema::create('hr_salary_structures', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->foreignId('salary_grade_id')->nullable()->constrained('hr_salary_grades')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('currency', 3)->default('ETB');
            $table->enum('payment_frequency', ['monthly', 'weekly', 'daily'])->default('monthly');
            $table->enum('status', ['draft', 'active', 'inactive', 'archived'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hr_salary_structure_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_structure_id')->constrained('hr_salary_structures')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->decimal('basic_salary', 15, 2);
            $table->string('currency', 3)->default('ETB');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->enum('status', ['draft', 'submitted', 'approved', 'active', 'superseded', 'rejected'])->default('draft');
            $table->json('change_summary')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['salary_structure_id', 'version_number'], 'hr_ssv_structure_version_unique');
            $table->index(['effective_from', 'effective_until'], 'hr_ssv_effective_dates_idx');
        });

        Schema::create('hr_salary_structure_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_structure_version_id')->constrained('hr_salary_structure_versions', 'id', 'hr_ssc_version_fk')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained('hr_salary_components')->restrictOnDelete();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('percentage_rate', 8, 4)->nullable();
            $table->string('calculation_basis', 100)->nullable();
            $table->json('calculation_config')->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->timestamps();
            $table->unique(['salary_structure_version_id', 'salary_component_id'], 'hr_salary_structure_component_unique');
        });

        Schema::create('hr_employee_salary_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('salary_structure_id')->constrained('hr_salary_structures')->restrictOnDelete();
            $table->foreignId('salary_structure_version_id')->constrained('hr_salary_structure_versions', 'id', 'hr_ess_version_fk')->restrictOnDelete();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'active', 'ended', 'cancelled'])->default('draft');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
            $table->index(['effective_from', 'effective_until'], 'hr_emp_salary_dates_idx');
        });

        Schema::create('hr_payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('payment_due_on')->nullable();
            $table->enum('proration_policy', ['none', 'calendar_days', 'working_days', 'fixed_divisor', 'school_policy'])->default('none');
            $table->decimal('fixed_proration_divisor', 10, 2)->nullable();
            $table->json('proration_config')->nullable();
            $table->enum('status', ['draft', 'open', 'processing', 'closed', 'cancelled'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['starts_on', 'ends_on']);
        });

        Schema::create('hr_payroll_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->unique()->constrained('hr_payroll_periods')->cascadeOnDelete();
            $table->decimal('total_budget', 15, 2);
            $table->string('currency', 3)->default('ETB');
            $table->enum('budget_basis', ['gross_salary', 'total_employer_cost'])->default('total_employer_cost');
            $table->decimal('reserved_amount', 15, 2)->default(0);
            $table->decimal('allocated_amount', 15, 2)->default(0);
            $table->decimal('actual_amount', 15, 2)->default(0);
            $table->enum('status', ['draft', 'submitted', 'approved', 'locked', 'closed'])->default('draft');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_department_payroll_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_budget_id')->constrained('hr_payroll_budgets')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->decimal('allocated_amount', 15, 2);
            $table->decimal('reserved_amount', 15, 2)->default(0);
            $table->decimal('actual_amount', 15, 2)->default(0);
            $table->enum('status', ['draft', 'submitted', 'approved', 'locked'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['payroll_budget_id', 'department_id'], 'hr_department_budget_unique');
        });

        Schema::create('hr_employee_salary_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('hr_payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('hr_positions')->nullOnDelete();
            $table->foreignId('employee_salary_structure_id')->constrained('hr_employee_salary_structures', 'id', 'hr_esa_salary_structure_fk')->restrictOnDelete();
            $table->decimal('basic_salary', 15, 2);
            $table->decimal('estimated_earnings', 15, 2)->default(0);
            $table->decimal('estimated_deductions', 15, 2)->default(0);
            $table->decimal('estimated_employer_contributions', 15, 2)->default(0);
            $table->decimal('estimated_net_salary', 15, 2)->default(0);
            $table->decimal('budget_cost_amount', 15, 2)->default(0);
            $table->enum('status', ['draft', 'submitted', 'hr_review', 'finance_verification', 'management_approval', 'approved', 'rejected', 'cancelled'])->default('draft');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hr_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finance_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hr_reviewed_at')->nullable();
            $table->timestamp('finance_verified_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['payroll_period_id', 'employee_id'], 'hr_employee_period_allocation_unique');
            $table->index(['department_id', 'status']);
        });

        Schema::create('hr_payroll_tax_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 50)->unique();
            $table->decimal('rate', 8, 4)->nullable();
            $table->decimal('fixed_amount', 15, 2)->nullable();
            $table->decimal('income_from', 15, 2)->nullable();
            $table->decimal('income_to', 15, 2)->nullable();
            $table->enum('calculation_type', ['percentage', 'fixed', 'progressive', 'formula']);
            $table->json('calculation_config')->nullable();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->enum('status', ['draft', 'active', 'inactive', 'archived'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['effective_from', 'effective_until', 'status'], 'hr_tax_effective_status_idx');
        });

        Schema::create('hr_payroll_pension_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 50)->unique();
            $table->decimal('employee_rate', 8, 4)->nullable();
            $table->decimal('employer_rate', 8, 4)->nullable();
            $table->decimal('employee_fixed_amount', 15, 2)->nullable();
            $table->decimal('employer_fixed_amount', 15, 2)->nullable();
            $table->string('calculation_basis', 100)->default('basic_salary');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->enum('status', ['draft', 'active', 'inactive', 'archived'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_payroll_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('hr_payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->enum('input_type', ['attendance', 'leave', 'unpaid_leave', 'overtime', 'bonus', 'commission', 'loan', 'allowance', 'deduction', 'other']);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 12, 3)->default(1);
            $table->decimal('rate', 15, 4)->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->date('input_date')->nullable();
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected', 'applied'])->default('draft');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['payroll_period_id', 'employee_id', 'input_type']);
        });

        Schema::create('hr_payroll_budget_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_budget_id')->constrained('hr_payroll_budgets')->cascadeOnDelete();
            $table->foreignId('from_department_budget_id')->constrained('hr_department_payroll_budgets')->restrictOnDelete();
            $table->foreignId('to_department_budget_id')->constrained('hr_department_payroll_budgets')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('reason', 500);
            $table->enum('status', ['draft', 'submitted', 'finance_review', 'approved', 'rejected', 'cancelled'])->default('draft');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->unique()->constrained('hr_payroll_periods')->restrictOnDelete();
            $table->string('run_number', 60)->unique();
            $table->enum('status', ['draft', 'calculating', 'calculated', 'hr_review', 'finance_verification', 'management_approval', 'approved', 'awaiting_finance_posting', 'posted', 'closed', 'reversed', 'cancelled'])->default('draft');
            $table->unsignedInteger('employee_count')->default(0);
            $table->decimal('basic_salary_total', 15, 2)->default(0);
            $table->decimal('earnings_total', 15, 2)->default(0);
            $table->decimal('gross_total', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('pension_employee_total', 15, 2)->default(0);
            $table->decimal('other_deductions_total', 15, 2)->default(0);
            $table->decimal('deduction_total', 15, 2)->default(0);
            $table->decimal('net_total', 15, 2)->default(0);
            $table->decimal('employer_contributions_total', 15, 2)->default(0);
            $table->decimal('total_employer_cost', 15, 2)->default(0);
            $table->json('calculation_summary')->nullable();
            $table->unsignedInteger('calculation_version')->default(1);
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('hr_payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('employee_salary_structure_id')->nullable()->constrained('hr_employee_salary_structures')->nullOnDelete();
            $table->json('employee_snapshot');
            $table->json('salary_structure_snapshot')->nullable();
            $table->decimal('basic_salary', 15, 2)->default(0);
            $table->decimal('total_earnings', 15, 2)->default(0);
            $table->decimal('gross_salary', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('employee_pension_amount', 15, 2)->default(0);
            $table->decimal('other_deductions', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('net_salary', 15, 2)->default(0);
            $table->decimal('employer_contributions', 15, 2)->default(0);
            $table->decimal('total_employer_cost', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('outstanding_amount', 15, 2)->default(0);
            $table->enum('payment_status', ['not_yet_paid', 'pending', 'partially_paid', 'paid', 'failed', 'on_hold', 'reversed', 'cancelled'])->default('not_yet_paid');
            $table->json('calculation_breakdown')->nullable();
            $table->unsignedInteger('formula_version')->default(1);
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id'], 'hr_payroll_run_employee_unique');
            $table->index(['employee_id', 'payment_status']);
        });

        Schema::create('hr_payroll_item_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained('hr_payroll_items')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->nullable()->constrained('hr_salary_components')->nullOnDelete();
            $table->string('component_code', 50);
            $table->string('component_name', 150);
            $table->enum('component_type', ['earning', 'deduction', 'employer_contribution']);
            $table->string('calculation_type', 50);
            $table->decimal('quantity', 12, 3)->nullable();
            $table->decimal('basis_amount', 15, 2)->nullable();
            $table->decimal('rate', 10, 4)->nullable();
            $table->decimal('amount', 15, 2);
            $table->unsignedInteger('formula_version')->default(1);
            $table->json('calculation_details')->nullable();
            $table->timestamps();
            $table->index(['payroll_item_id', 'component_type']);
        });

        Schema::create('hr_payroll_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->cascadeOnDelete();
            $table->string('stage', 60);
            $table->enum('decision', ['pending', 'approved', 'rejected', 'returned', 'cancelled']);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('snapshot_totals')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['payroll_run_id', 'stage', 'decision']);
        });

        Schema::create('hr_payroll_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->nullable()->constrained('hr_payroll_runs')->nullOnDelete();
            $table->foreignId('payroll_item_id')->nullable()->constrained('hr_payroll_items')->nullOnDelete();
            $table->foreignId('apply_to_period_id')->nullable()->constrained('hr_payroll_periods')->nullOnDelete();
            $table->foreignId('applied_to_payroll_item_id')->nullable()->constrained('hr_payroll_items')->nullOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->enum('adjustment_type', ['earning', 'deduction', 'correction', 'arrears', 'recovery', 'reversal']);
            $table->string('description', 255);
            $table->decimal('amount', 15, 2);
            $table->string('reason', 500);
            $table->string('supporting_document_path')->nullable();
            $table->enum('status', ['draft', 'submitted', 'hr_review', 'finance_review', 'approved', 'rejected', 'applied'])->default('draft');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hr_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finance_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
        });

        Schema::create('hr_payroll_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained('hr_payroll_items')->restrictOnDelete();
            $table->foreignId('original_payment_id')->nullable()->constrained('hr_payroll_payments')->nullOnDelete();
            $table->string('reference_number', 100)->unique();
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->date('payment_date')->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'mobile_money', 'other'])->default('bank_transfer');
            $table->enum('status', ['pending', 'processing', 'confirmed', 'failed', 'cancelled', 'reversed'])->default('pending');
            $table->string('provider_reference', 150)->nullable();
            $table->string('account_reference', 150)->nullable();
            $table->string('proof_document_path')->nullable();
            $table->text('failure_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->index(['payroll_item_id', 'status']);
        });

        Schema::create('hr_payroll_payment_reversals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_payment_id')->constrained('hr_payroll_payments')->restrictOnDelete();
            $table->string('reversal_reference', 100)->unique();
            $table->decimal('amount', 15, 2);
            $table->string('reason', 500);
            $table->string('proof_document_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'posted'])->default('pending');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hr_payroll_account_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('mapping_type', 80)->unique();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('configured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_payroll_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->decimal('approved_payroll_amount', 15, 2)->default(0);
            $table->decimal('journal_amount', 15, 2)->default(0);
            $table->decimal('payment_amount', 15, 2)->default(0);
            $table->decimal('outstanding_amount', 15, 2)->default(0);
            $table->enum('status', ['pending', 'matched', 'partially_matched', 'mismatch', 'resolved'])->default('pending');
            $table->text('reason')->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
            $table->index(['payroll_run_id', 'status']);
        });

        Schema::create('hr_payroll_reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reconciliation_id')->constrained('hr_payroll_reconciliations')->cascadeOnDelete();
            $table->string('source_type', 80);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('reference_number', 120)->nullable();
            $table->decimal('expected_amount', 15, 2)->default(0);
            $table->decimal('actual_amount', 15, 2)->default(0);
            $table->decimal('difference_amount', 15, 2)->default(0);
            $table->enum('status', ['pending', 'matched', 'mismatch', 'resolved'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['source_type', 'source_id']);
        });

    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'hr_payroll_reconciliation_items',
            'hr_payroll_reconciliations',
            'hr_payroll_payment_reversals',
            'hr_payroll_payments',
            'hr_payroll_adjustments',
            'hr_payroll_approvals',
            'hr_payroll_item_components',
            'hr_payroll_items',
            'hr_payroll_runs',
            'hr_payroll_budget_transfers',
            'hr_payroll_inputs',
            'hr_employee_salary_allocations',
            'hr_department_payroll_budgets',
            'hr_payroll_budgets',
            'hr_employee_salary_structures',
            'hr_salary_structure_components',
            'hr_salary_structure_versions',
            'hr_salary_structures',
            'hr_payroll_pension_configurations',
            'hr_payroll_tax_configurations',
            'hr_payroll_account_mappings',
            'hr_payroll_periods',
            'hr_salary_components',
            'hr_salary_grades',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }
};

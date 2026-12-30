<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_staff_attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('session_number', 40)->unique();
            $table->string('name', 160);
            $table->string('shift_code', 40)->default('regular');
            $table->date('attendance_date')->index();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->string('status', 24)->default('open')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['attendance_date', 'shift_code'], 'hr_staff_att_date_shift_unique');
        });

        Schema::create('hr_staff_attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('hr_staff_attendance_sessions')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->date('attendance_date')->index();
            $table->string('status', 24)->index();
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['session_id', 'employee_id'], 'hr_staff_att_session_employee_unique');
            $table->index(['employee_id', 'attendance_date'], 'hr_staff_att_employee_date_idx');
            $table->index(['attendance_date', 'status'], 'hr_staff_att_date_status_idx');
        });

        Schema::create('hr_staff_attendance_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained('hr_staff_attendance_records')->restrictOnDelete();
            $table->json('original_values');
            $table->json('proposed_values');
            $table->text('reason');
            $table->string('status', 24)->default('pending')->index();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
            $table->index(['attendance_record_id', 'status'], 'hr_att_corr_record_status_idx');
        });

        Schema::create('hr_holidays', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->date('holiday_date')->unique();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hr_leave_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_paid')->default(true);
            $table->boolean('requires_document')->default(false);
            $table->boolean('exclude_weekends')->default(true);
            $table->boolean('exclude_holidays')->default(true);
            $table->decimal('annual_entitlement_days', 8, 2)->nullable();
            $table->decimal('accrual_days_per_month', 8, 2)->default(0);
            $table->decimal('carryover_limit_days', 8, 2)->default(0);
            $table->unsignedSmallInteger('minimum_notice_days')->default(0);
            $table->unsignedSmallInteger('maximum_consecutive_days')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('hr_leave_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 40)->unique();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('hr_leave_types')->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('number_of_days', 8, 2);
            $table->text('reason');
            $table->string('supporting_document_path', 500)->nullable();
            $table->date('requested_on');
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'starts_on', 'ends_on'], 'hr_leave_emp_period_idx');
            $table->index(['status', 'starts_on'], 'hr_leave_status_start_idx');
        });

        Schema::create('hr_leave_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('hr_leave_types')->restrictOnDelete();
            $table->unsignedSmallInteger('period_year');
            $table->decimal('opening_balance', 9, 2)->default(0);
            $table->decimal('earned_days', 9, 2)->default(0);
            $table->decimal('used_days', 9, 2)->default(0);
            $table->decimal('pending_days', 9, 2)->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'period_year'], 'hr_leave_balance_employee_type_year_unique');
        });

        Schema::create('hr_leave_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('balance_id')->nullable()->constrained('hr_leave_balances')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('hr_leave_types')->restrictOnDelete();
            $table->foreignId('leave_request_id')->nullable()->constrained('hr_leave_requests')->restrictOnDelete();
            $table->string('transaction_type', 32);
            $table->decimal('amount_days', 9, 2);
            $table->string('reference_key', 180)->unique();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'leave_type_id', 'created_at'], 'hr_leave_txn_employee_type_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_leave_transactions');
        Schema::dropIfExists('hr_leave_balances');
        Schema::dropIfExists('hr_leave_requests');
        Schema::dropIfExists('hr_leave_types');
        Schema::dropIfExists('hr_holidays');
        Schema::dropIfExists('hr_staff_attendance_corrections');
        Schema::dropIfExists('hr_staff_attendance_records');
        Schema::dropIfExists('hr_staff_attendance_sessions');
    }
};

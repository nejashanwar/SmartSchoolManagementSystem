<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $createTable = static function (string $name, callable $definition): void {
            if (! Schema::hasTable($name)) {
                Schema::create($name, $definition);
            }
        };

        $createTable('hr_departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 40)->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('head_employee_id')->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->timestamps();
            $table->unique('name');
        });

        $createTable('hr_positions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->string('title', 120);
            $table->string('code', 40)->unique();
            $table->text('description')->nullable();
            $table->string('minimum_qualification', 160)->nullable();
            $table->string('salary_grade_reference', 80)->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->boolean('is_teaching_position')->default(false)->index();
            $table->timestamps();
            $table->unique(['department_id', 'title']);
        });

        $createTable('hr_employees', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            $table->foreignId('teacher_profile_id')->nullable()->unique()->constrained('teacher_profiles')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('hr_departments')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('hr_positions')->restrictOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('hr_employees')->nullOnDelete();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('gender', 24)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable()->index();
            $table->text('address')->nullable();
            $table->string('employee_category', 32)->default('other')->index();
            $table->string('employment_type', 32)->nullable();
            $table->string('employment_status', 24)->default('draft')->index();
            $table->date('joined_on')->nullable()->index();
            $table->date('separated_on')->nullable();
            $table->string('work_location', 160)->nullable();
            $table->timestamps();
            $table->index(['department_id', 'employment_status']);
            $table->index(['position_id', 'employment_status']);
        });

        $departmentForeignKeys = collect(Schema::getForeignKeys('hr_departments'));
        if (! $departmentForeignKeys->contains('name', 'hr_departments_head_employee_id_foreign')) {
            Schema::table('hr_departments', function (Blueprint $table): void {
                $table->foreign('head_employee_id')->references('id')->on('hr_employees')->nullOnDelete();
            });
        }

        $createTable('hr_employee_emergency_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('phone', 40);
            $table->string('relationship', 80)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index(['employee_id', 'is_primary']);
        });

        $createTable('hr_employee_qualifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->string('education_level', 120)->nullable();
            $table->string('institution', 180)->nullable();
            $table->string('field_of_study', 180)->nullable();
            $table->string('qualification', 180)->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->text('professional_certifications')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'graduation_year']);
        });

        $createTable('hr_employee_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('hr_employees')->restrictOnDelete();
            $table->string('document_group_id', 36);
            $table->string('document_type', 60)->index();
            $table->string('title', 180);
            $table->string('file_path', 500);
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_status', 24)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->foreignId('previous_document_id')->nullable()->constrained('hr_employee_documents')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'document_type', 'version_number'], 'hr_emp_doc_ver_idx');
            $table->unique(['document_group_id', 'version_number'], 'hr_emp_doc_group_version_unique');
        });

        $documentIndexes = collect(Schema::getIndexes('hr_employee_documents'))->pluck('name');
        if (! $documentIndexes->contains('hr_emp_doc_ver_idx')) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->index(['employee_id', 'document_type', 'version_number'], 'hr_emp_doc_ver_idx');
            });
        }

        if (! $documentIndexes->contains('hr_emp_doc_group_version_unique')) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->unique(['document_group_id', 'version_number'], 'hr_emp_doc_group_version_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_employee_documents');
        Schema::dropIfExists('hr_employee_qualifications');
        Schema::dropIfExists('hr_employee_emergency_contacts');
        Schema::table('hr_departments', function (Blueprint $table): void {
            $table->dropForeign(['head_employee_id']);
        });
        Schema::dropIfExists('hr_employees');
        Schema::dropIfExists('hr_positions');
        Schema::dropIfExists('hr_departments');
    }
};

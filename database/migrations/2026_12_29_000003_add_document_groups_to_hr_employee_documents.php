<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hr_employee_documents', 'document_group_id')) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->string('document_group_id', 36)->nullable()->after('employee_id');
            });
        }

        $documentGroups = [];
        DB::table('hr_employee_documents')->orderBy('id')->get([
            'id', 'previous_document_id', 'document_group_id',
        ])->each(function (object $document) use (&$documentGroups): void {
            $groupId = $document->document_group_id;

            if (! $groupId) {
                $groupId = $document->previous_document_id
                    ? ($documentGroups[$document->previous_document_id] ?? (string) Str::uuid())
                    : (string) Str::uuid();

                DB::table('hr_employee_documents')
                    ->where('id', $document->id)
                    ->update(['document_group_id' => $groupId]);
            }

            $documentGroups[$document->id] = $groupId;
        });

        Schema::table('hr_employee_documents', function (Blueprint $table): void {
            $table->string('document_group_id', 36)->nullable(false)->change();
        });

        $indexes = collect(Schema::getIndexes('hr_employee_documents'));

        if ($indexes->contains('name', 'hr_emp_doc_ver_unique')) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->dropUnique('hr_emp_doc_ver_unique');
            });
        }

        $indexes = collect(Schema::getIndexes('hr_employee_documents'));
        if (! $indexes->contains('name', 'hr_emp_doc_group_version_unique')) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->unique(['document_group_id', 'version_number'], 'hr_emp_doc_group_version_unique');
            });
        }
    }

    public function down(): void
    {
        $indexes = collect(Schema::getIndexes('hr_employee_documents'));

        if ($indexes->contains('name', 'hr_emp_doc_group_version_unique')) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->dropUnique('hr_emp_doc_group_version_unique');
            });
        }

        Schema::table('hr_employee_documents', function (Blueprint $table): void {
            $table->dropColumn('document_group_id');
            $table->unique(['employee_id', 'document_type', 'version_number'], 'hr_emp_doc_ver_unique');
        });
    }
};

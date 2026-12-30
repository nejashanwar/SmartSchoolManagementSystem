<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hr_employee_documents', 'document_group_id')) {
            return;
        }

        $column = collect(Schema::getColumns('hr_employee_documents'))
            ->firstWhere('name', 'document_group_id');

        if ($column && $column['nullable']) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->string('document_group_id', 36)->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('hr_employee_documents', 'document_group_id')) {
            return;
        }

        $column = collect(Schema::getColumns('hr_employee_documents'))
            ->firstWhere('name', 'document_group_id');

        if ($column && ! $column['nullable']) {
            Schema::table('hr_employee_documents', function (Blueprint $table): void {
                $table->string('document_group_id', 36)->nullable()->change();
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_payroll_adjustments', function (Blueprint $table): void {
            $table->foreignId('apply_to_period_id')->nullable()->after('payroll_item_id')->constrained('hr_payroll_periods')->restrictOnDelete();
            $table->foreignId('applied_to_payroll_item_id')->nullable()->after('approved_by')->constrained('hr_payroll_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hr_payroll_adjustments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('applied_to_payroll_item_id');
            $table->dropConstrainedForeignId('apply_to_period_id');
        });
    }
};

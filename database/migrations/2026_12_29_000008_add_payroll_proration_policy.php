<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_payroll_periods', function (Blueprint $table): void {
            $table->string('proration_policy', 24)->default('none')->after('ends_on');
            $table->decimal('fixed_proration_divisor', 8, 2)->nullable()->after('proration_policy');
        });
    }

    public function down(): void
    {
        Schema::table('hr_payroll_periods', function (Blueprint $table): void {
            $table->dropColumn(['proration_policy', 'fixed_proration_divisor']);
        });
    }
};

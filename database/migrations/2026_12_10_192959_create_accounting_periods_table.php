<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_periods', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('fiscal_year_id')
                ->constrained('fiscal_years')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('period_number');
            $table->string('name', 100);

            $table->date('starts_on');
            $table->date('ends_on');

            $table->string('status', 20)->default('open')->index();

            $table->text('notes')->nullable();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('closed_at')->nullable();

            $table->foreignId('locked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('locked_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['fiscal_year_id', 'period_number'],
                'accounting_periods_fy_number_unique',
            );

            $table->index(
                ['fiscal_year_id', 'starts_on', 'ends_on'],
                'accounting_periods_fy_dates_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_periods');
    }
};

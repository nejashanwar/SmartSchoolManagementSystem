<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chart_of_accounts', function (Blueprint $table): void {
            $table->boolean('is_cash_account')
                ->default(false)
                ->after('is_group');

            $table->string('cash_flow_category', 20)
                ->nullable()
                ->after('is_cash_account');

            $table->index(
                ['is_cash_account', 'cash_flow_category'],
                'coa_cash_flow_classification_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('chart_of_accounts', function (Blueprint $table): void {
            $table->dropIndex('coa_cash_flow_classification_index');
            $table->dropColumn([
                'is_cash_account',
                'cash_flow_category',
            ]);
        });
    }
};

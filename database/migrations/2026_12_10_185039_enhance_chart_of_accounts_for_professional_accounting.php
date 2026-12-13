<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chart_of_accounts', function (Blueprint $table): void {
            $table->string('normal_balance', 10)
                ->default('debit')
                ->after('account_subtype');

            $table->string('statement_classification', 40)
                ->nullable()
                ->after('normal_balance');

            $table->boolean('is_control_account')
                ->default(false)
                ->after('is_group');

            $table->boolean('is_contra_account')
                ->default(false)
                ->after('is_control_account');

            $table->boolean('allow_manual_entries')
                ->default(true)
                ->after('is_contra_account');

            $table->boolean('is_reconcilable')
                ->default(false)
                ->after('allow_manual_entries');

            $table->boolean('requires_cost_center')
                ->default(false)
                ->after('is_reconcilable');

            $table->index(
                ['account_type', 'normal_balance'],
                'coa_type_normal_balance_index',
            );

            $table->index(
                ['statement_classification', 'is_active'],
                'coa_statement_classification_index',
            );
        });

        DB::table('chart_of_accounts')
            ->whereIn('account_type', ['liability', 'equity', 'revenue'])
            ->update(['normal_balance' => 'credit']);

        DB::table('chart_of_accounts')
            ->whereIn('account_type', ['asset', 'liability', 'equity', 'revenue', 'expense'])
            ->update([
                'statement_classification' => DB::raw('account_type'),
            ]);
    }

    public function down(): void
    {
        Schema::table('chart_of_accounts', function (Blueprint $table): void {
            $table->dropIndex('coa_type_normal_balance_index');
            $table->dropIndex('coa_statement_classification_index');

            $table->dropColumn([
                'normal_balance',
                'statement_classification',
                'is_control_account',
                'is_contra_account',
                'allow_manual_entries',
                'is_reconcilable',
                'requires_cost_center',
            ]);
        });
    }
};

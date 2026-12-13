<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chart_of_accounts')) {
            throw new RuntimeException('Chart of Accounts table does not exist.');
        }

        $existing = DB::table('chart_of_accounts')->where('code', '3900')->first();

        if ($existing) {
            if ($existing->account_type !== 'equity') {
                throw new RuntimeException('Account code 3900 already exists but is not an equity account. Resolve the code conflict before migrating.');
            }

            return;
        }

        $now = Carbon::now();

        DB::table('chart_of_accounts')->insert([
            'code' => '3900',
            'name' => 'Accumulated Fund Balance / Retained Earnings',
            'account_type' => 'equity',
            'account_subtype' => 'retained_earnings',
            'normal_balance' => 'credit',
            'statement_classification' => 'equity',
            'parent_id' => null,
            'is_group' => false,
            'is_control_account' => false,
            'is_contra_account' => false,
            'allow_manual_entries' => false,
            'is_reconcilable' => false,
            'requires_cost_center' => false,
            'is_cash_account' => false,
            'cash_flow_category' => null,
            'is_active' => true,
            'description' => 'System account for fiscal-year closing and accumulated fund balance carry-forward.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        // Deliberately retain this system account to protect posted accounting history.
    }
};

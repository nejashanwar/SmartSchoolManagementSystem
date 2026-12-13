<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve the legacy account and its historical journal lines.
        DB::table('chart_of_accounts')
            ->where('code', '1000')
            ->update([
                'name' => 'cash and bank',
                'is_cash_account' => false,
                'updated_at' => now(),
            ]);

        // Create a dedicated cash-on-hand account for new transactions.
        $exists = DB::table('chart_of_accounts')
            ->where('code', '1010')
            ->exists();

        if (! $exists) {
            DB::table('chart_of_accounts')->insert([
                'code' => '1010',
                'name' => 'Cash on Hand',
                'account_type' => 'asset',
                'normal_balance' => 'debit',
                'statement_classification' => 'asset',
                'is_group' => false,
                'is_active' => true,
                'is_control_account' => false,
                'is_contra_account' => false,
                'allow_manual_entries' => true,
                'is_reconcilable' => false,
                'requires_cost_center' => false,
                'is_cash_account' => true,
                'cash_flow_category' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $cashAccount = DB::table('chart_of_accounts')
            ->where('code', '1010')
            ->first();

        if ($cashAccount) {
            $hasJournalLines = DB::table('journal_entry_lines')
                ->where('account_id', $cashAccount->id)
                ->exists();

            if ($hasJournalLines) {
                throw new RuntimeException(
                    'Cannot remove account 1010 because journal lines reference it.'
                );
            }

            DB::table('chart_of_accounts')
                ->where('id', $cashAccount->id)
                ->delete();
        }

        // Restore the state created by the previous migration.
        DB::table('chart_of_accounts')
            ->where('code', '1000')
            ->update([
                'name' => 'Cash on Hand',
                'is_cash_account' => true,
                'updated_at' => now(),
            ]);
    }
};

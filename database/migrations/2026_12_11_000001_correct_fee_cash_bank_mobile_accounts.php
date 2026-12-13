<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('chart_of_accounts')
                ->where('code', '1000')
                ->update([
                    'name' => 'Cash on Hand',
                    'is_cash_account' => true,
                    'cash_flow_category' => null,
                    'updated_at' => now(),
                ]);

            DB::table('chart_of_accounts')
                ->whereIn('code', ['100010', '50000'])
                ->update([
                    'is_cash_account' => false,
                    'updated_at' => now(),
                ]);

            $accounts = [
                [
                    'code' => '1020',
                    'name' => 'Bank Account',
                    'account_type' => 'asset',
                    'account_subtype' => 'bank',
                    'normal_balance' => 'debit',
                    'statement_classification' => 'asset',
                    'is_reconcilable' => true,
                    'description' => 'Bank deposits and bank-transfer fee receipts and refunds.',
                ],
                [
                    'code' => '1030',
                    'name' => 'Mobile Money',
                    'account_type' => 'asset',
                    'account_subtype' => 'mobile_money',
                    'normal_balance' => 'debit',
                    'statement_classification' => 'asset',
                    'is_reconcilable' => true,
                    'description' => 'Mobile money balances and mobile-money fee receipts and refunds.',
                ],
            ];

            foreach ($accounts as $account) {
                DB::table('chart_of_accounts')->updateOrInsert(
                    ['code' => $account['code']],
                    array_merge($account, [
                        'parent_id' => null,
                        'is_group' => false,
                        'is_control_account' => false,
                        'is_contra_account' => false,
                        'allow_manual_entries' => true,
                        'requires_cost_center' => false,
                        'is_cash_account' => true,
                        'cash_flow_category' => null,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]),
                );
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            foreach (['1020', '1030'] as $code) {
                $account = DB::table('chart_of_accounts')
                    ->where('code', $code)
                    ->first();

                if ($account) {
                    $hasLines = DB::table('journal_entry_lines')
                        ->where('chart_of_account_id', $account->id)
                        ->exists();

                    if (! $hasLines) {
                        DB::table('chart_of_accounts')
                            ->where('id', $account->id)
                            ->delete();
                    }
                }
            }

            DB::table('chart_of_accounts')
                ->where('code', '1000')
                ->update([
                    'name' => 'cash and bank',
                    'is_cash_account' => false,
                    'updated_at' => now(),
                ]);

            DB::table('chart_of_accounts')
                ->where('code', '100010')
                ->update([
                    'is_cash_account' => true,
                    'updated_at' => now(),
                ]);

            DB::table('chart_of_accounts')
                ->where('code', '50000')
                ->update([
                    'is_cash_account' => true,
                    'updated_at' => now(),
                ]);
        });
    }
};

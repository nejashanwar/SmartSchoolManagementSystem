<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class FinanceReceivableAccountService
{
    public function resolve(User $actor): ChartOfAccount
    {
        $accounts = ChartOfAccount::query()
            ->where('account_subtype', 'accounts_receivable')
            ->lockForUpdate()
            ->get();

        if ($accounts->count() > 1) {
            throw ValidationException::withMessages([
                'receivable_account_id' =>
                    'Multiple Accounts Receivable accounts use the accounts_receivable subtype. Please review Chart of Accounts.',
            ]);
        }

        $account = $accounts->first();

        if (! $account) {
            $account = app(ChartOfAccountService::class)->create($actor, [
                'name' => 'Accounts Receivable',
                'account_type' => ChartOfAccount::TYPE_ASSET,
                'account_subtype' => 'accounts_receivable',
                'parent_id' => null,
                'is_group' => false,
                'is_active' => true,
            ]);
        }

        if (
            $account->account_type !== ChartOfAccount::TYPE_ASSET
            || ! $account->isPostable()
        ) {
            throw ValidationException::withMessages([
                'receivable_account_id' =>
                    'Accounts Receivable must be an active, postable asset account.',
            ]);
        }

        return $account;
    }
}

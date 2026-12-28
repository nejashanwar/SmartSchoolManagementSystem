<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use Illuminate\Validation\ValidationException;

class FinanceAccountResolver
{
    public function resolve(
        string $subtype,
        string $accountType,
        string $label,
    ): ChartOfAccount {
        $accounts = ChartOfAccount::query()
            ->where('account_subtype', $subtype)
            ->where('account_type', $accountType)
            ->where('is_active', true)
            ->where('is_group', false)
            ->lockForUpdate()
            ->get();

        if ($accounts->count() !== 1 || ! $accounts->first()->isPostable()) {
            throw ValidationException::withMessages([
                'chart_of_accounts' =>
                    "Finance requires exactly one active, postable {$label} account with subtype '{$subtype}' and type '{$accountType}'. Please configure it in Chart of Accounts.",
            ]);
        }

        return $accounts->first();
    }
}

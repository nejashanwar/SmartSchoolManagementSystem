<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChartOfAccountService
{
    public function create(User $actor, array $data): ChartOfAccount
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): ChartOfAccount {
            $this->validateParent($validated);

            $validated['code'] = app(CodeGenerator::class)->generate(
                new ChartOfAccount(),
                'code',
                $this->codePrefixForType($validated['account_type']),
                padding: 3,
                separator: '',
                maxNumber: 999,
            );

            $account = ChartOfAccount::query()->create($validated);

            AuditEvent::record('finance.chart_of_account.created', $account, [
                'code' => $account->code,
                'name' => $account->name,
                'account_type' => $account->account_type,
                'normal_balance' => $account->normal_balance,
                'is_contra_account' => $account->is_contra_account,
                'parent_id' => $account->parent_id,
            ], causer: $actor);

            return $account->load('parent');
        });
    }

    public function update(
        ChartOfAccount $account,
        User $actor,
        array $data,
    ): ChartOfAccount {
        $validated = $this->validateData($data, $account);

        return DB::transaction(function () use ($account, $actor, $validated): ChartOfAccount {
            $locked = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($account->id);

            if ($validated['account_type'] !== $locked->account_type) {
                throw ValidationException::withMessages([
                    'account_type' => 'An account type cannot be changed after its account code has been assigned.',
                ]);
            }

            // Account codes are permanent identifiers. Never accept a client-supplied replacement.
            $validated['code'] = $locked->code;

            $this->validateParent($validated, $locked);

            if (! $validated['is_group'] && $locked->children()->exists()) {
                throw ValidationException::withMessages([
                    'is_group' => 'An account with child accounts must remain a group account.',
                ]);
            }

            if ($locked->journalEntryLines()->exists()) {
                $protectedFields = [
                    'account_type',
                    'parent_id',
                    'is_group',
                    'normal_balance',
                    'statement_classification',
                    'is_contra_account',
                    'is_control_account',
                    'is_cash_account',
                    'cash_flow_category',
                ];

                foreach ($protectedFields as $field) {
                    if (($validated[$field] ?? null) != $locked->{$field}) {
                        throw ValidationException::withMessages([
                            $field => 'This accounting classification cannot be changed because journal entry lines already use this account.',
                        ]);
                    }
                }
            }

            $locked->update($validated);

            AuditEvent::record('finance.chart_of_account.updated', $locked, [
                'code' => $locked->code,
                'name' => $locked->name,
                'normal_balance' => $locked->normal_balance,
                'statement_classification' => $locked->statement_classification,
            ], causer: $actor);

            return $locked->refresh()->load('parent');
        });
    }

    private function validateData(
        array $data,
        ?ChartOfAccount $account = null,
    ): array {
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'account_type' => ['required', 'string', Rule::in(ChartOfAccount::TYPES)],
            'account_subtype' => ['nullable', 'string', 'max:50'],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:chart_of_accounts,id',
                Rule::notIn($account ? [$account->id] : []),
            ],
            'is_group' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],

            'normal_balance' => [
                'sometimes',
                'string',
                Rule::in(ChartOfAccount::NORMAL_BALANCES),
            ],
            'statement_classification' => [
                'sometimes',
                'string',
                Rule::in(ChartOfAccount::STATEMENT_CLASSIFICATIONS),
            ],

            'is_control_account' => ['sometimes', 'boolean'],
            'is_contra_account' => ['sometimes', 'boolean'],
            'allow_manual_entries' => ['sometimes', 'boolean'],
            'is_reconcilable' => ['sometimes', 'boolean'],
            'requires_cost_center' => ['sometimes', 'boolean'],

            'is_cash_account' => ['sometimes', 'boolean'],
            'cash_flow_category' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['operating', 'investing', 'financing']),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $validator->after(function ($validator) use ($data, $account): void {
            $type = $data['account_type'] ?? null;

            $contra = array_key_exists('is_contra_account', $data)
                ? filter_var($data['is_contra_account'], FILTER_VALIDATE_BOOLEAN)
                : (bool) ($account?->is_contra_account ?? false);

            $isGroup = array_key_exists('is_group', $data)
                ? filter_var($data['is_group'], FILTER_VALIDATE_BOOLEAN)
                : (bool) ($account?->is_group ?? false);

            $isCash = array_key_exists('is_cash_account', $data)
                ? filter_var($data['is_cash_account'], FILTER_VALIDATE_BOOLEAN)
                : (bool) ($account?->is_cash_account ?? false);

            $isControl = array_key_exists('is_control_account', $data)
                ? filter_var($data['is_control_account'], FILTER_VALIDATE_BOOLEAN)
                : (bool) ($account?->is_control_account ?? false);

            $isReconcilable = array_key_exists('is_reconcilable', $data)
                ? filter_var($data['is_reconcilable'], FILTER_VALIDATE_BOOLEAN)
                : (bool) ($account?->is_reconcilable ?? false);

            $normalBalance = $data['normal_balance']
                ?? ChartOfAccount::suggestedNormalBalance(
                    $type ?? ChartOfAccount::TYPE_ASSET,
                    $contra,
                );

            $classification = $data['statement_classification']
                ?? $type;

            if ($type && $classification !== $type) {
                $validator->errors()->add(
                    'statement_classification',
                    'The statement classification must match the account type.',
                );
            }

            if ($type && $normalBalance !== ChartOfAccount::suggestedNormalBalance($type, $contra)) {
                $validator->errors()->add(
                    'normal_balance',
                    'The normal balance does not match the account type and contra-account setting.',
                );
            }

            if ($isCash && $type !== ChartOfAccount::TYPE_ASSET) {
                $validator->errors()->add(
                    'is_cash_account',
                    'Only an asset account can be marked as a cash or bank account.',
                );
            }

            $cashCategory = $data['cash_flow_category']
                ?? $account?->cash_flow_category;

            if ($isCash && filled($cashCategory)) {
                $validator->errors()->add(
                    'cash_flow_category',
                    'Cash and bank accounts must not have a counter-account cash flow category.',
                );
            }

            if ($isCash && $contra) {
                $validator->errors()->add(
                    'is_contra_account',
                    'A cash or bank account cannot be a contra account.',
                );
            }

            if ($isGroup && ($isCash || $isControl || $isReconcilable)) {
                $validator->errors()->add(
                    'is_group',
                    'Group accounts cannot be cash accounts, control accounts, or reconcilable accounts.',
                );
            }

            if ($isControl && $isGroup) {
                $validator->errors()->add(
                    'is_control_account',
                    'A control account must be a postable account, not a group account.',
                );
            }

            if ($isReconcilable && $type !== ChartOfAccount::TYPE_ASSET
                && $type !== ChartOfAccount::TYPE_LIABILITY) {
                $validator->errors()->add(
                    'is_reconcilable',
                    'Only asset or liability accounts can be marked for reconciliation.',
                );
            }
        });

        $validated = $validator->validate();

        $validated['is_contra_account'] = (bool) ($validated['is_contra_account']
            ?? $account?->is_contra_account
            ?? false);

        $validated['normal_balance'] = $validated['normal_balance']
            ?? ChartOfAccount::suggestedNormalBalance(
                $validated['account_type'],
                $validated['is_contra_account'],
            );

        $validated['statement_classification'] = $validated['statement_classification']
            ?? $validated['account_type'];

        $validated['is_control_account'] = (bool) ($validated['is_control_account']
            ?? $account?->is_control_account
            ?? false);

        $validated['allow_manual_entries'] = (bool) ($validated['allow_manual_entries']
            ?? $account?->allow_manual_entries
            ?? true);

        $validated['is_reconcilable'] = (bool) ($validated['is_reconcilable']
            ?? $account?->is_reconcilable
            ?? false);

        $validated['requires_cost_center'] = (bool) ($validated['requires_cost_center']
            ?? $account?->requires_cost_center
            ?? false);

        $validated['is_cash_account'] = (bool) ($validated['is_cash_account']
            ?? $account?->is_cash_account
            ?? false);

        $validated['cash_flow_category'] = $validated['cash_flow_category']
            ?? $account?->cash_flow_category;

        return $validated;
    }

    private function codePrefixForType(string $type): string
    {
        return match ($type) {
            ChartOfAccount::TYPE_ASSET => '1',
            ChartOfAccount::TYPE_LIABILITY => '2',
            ChartOfAccount::TYPE_EQUITY => '3',
            ChartOfAccount::TYPE_REVENUE => '4',
            ChartOfAccount::TYPE_EXPENSE => '5',
            default => throw new \InvalidArgumentException(
                "Unsupported chart of account type: {$type}"
            ),
        };
    }

    private function validateParent(
        array $data,
        ?ChartOfAccount $account = null,
    ): ?ChartOfAccount {
        if (empty($data['parent_id'])) {
            return null;
        }

        $parent = ChartOfAccount::query()
            ->lockForUpdate()
            ->findOrFail($data['parent_id']);

        if (! $parent->is_active || ! $parent->is_group) {
            throw ValidationException::withMessages([
                'parent_id' => 'The parent must be an active group account.',
            ]);
        }

        if ($parent->account_type !== $data['account_type']) {
            throw ValidationException::withMessages([
                'parent_id' => 'A child account must have the same account type as its parent.',
            ]);
        }

        if ($account && $this->isDescendantOf($parent, $account)) {
            throw ValidationException::withMessages([
                'parent_id' => 'An account cannot be moved beneath one of its own child accounts.',
            ]);
        }

        return $parent;
    }

    private function isDescendantOf(
        ChartOfAccount $candidate,
        ChartOfAccount $account,
    ): bool {
        $parentId = $candidate->parent_id;

        while ($parentId !== null) {
            if ((int) $parentId === (int) $account->id) {
                return true;
            }

            $parentId = ChartOfAccount::query()
                ->whereKey($parentId)
                ->value('parent_id');
        }

        return false;
    }
}

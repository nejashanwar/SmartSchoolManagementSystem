<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoodsReceiptFinanceIntegrationService
{
    private const INVENTORY_ASSET_SUBTYPE = 'inventory_asset';

    private const GRNI_SUBTYPE = 'goods_received_not_invoiced';

    public function recordConfirmedReceipt(
        GoodsReceipt $receipt,
        User $actor,
        Collection $receiptItems,
    ): JournalEntry {
        return DB::transaction(function () use (
            $receipt,
            $actor,
            $receiptItems,
        ): JournalEntry {
            $existing = JournalEntry::query()
                ->where('source_type', 'goods_receipt')
                ->where('source_id', $receipt->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A Finance journal already exists for this Goods Receipt. Duplicate accounting entries are not allowed.',
                ]);
            }

            $totalCents = 0;

            foreach ($receiptItems as $line) {
                $receivedMilli = $this->toMilliunits($line->received_quantity);
                $damagedMilli = $this->toMilliunits($line->damaged_quantity);
                $goodMilli = $receivedMilli - $damagedMilli;

                if ($goodMilli <= 0) {
                    continue;
                }

                if (! $line->inventory_item_id) {
                    throw ValidationException::withMessages([
                        'items' => "The accepted quantity of {$line->item_name} has no inventory item mapping. Finance integration cannot classify it automatically.",
                    ]);
                }

                $item = $line->inventoryItem;

                if (
                    ! $item
                    || ! $item->is_active
                    || ! in_array($item->item_type, ['consumable', 'non_consumable'], true)
                ) {
                    throw ValidationException::withMessages([
                        'items' => "The accepted quantity of {$line->item_name} is not mapped to an active supported inventory item.",
                    ]);
                }

                if (
                    $item->item_type === 'non_consumable'
                    && ($goodMilli % 1000) !== 0
                ) {
                    throw ValidationException::withMessages([
                        'items' => "The accepted quantity of fixed asset {$line->item_name} must be a whole number.",
                    ]);
                }

                $unitCostCents = (int) round(
                    ((float) $line->unit_cost) * 100,
                );

                if ($unitCostCents <= 0) {
                    throw ValidationException::withMessages([
                        'items' => "The unit cost for {$line->item_name} must be greater than zero before Finance can recognize the receipt.",
                    ]);
                }

                // Quantity is stored to 3 decimal places; cost is stored to 2.
                $lineCents = intdiv(
                    ($goodMilli * $unitCostCents) + 500,
                    1000,
                );

                $totalCents += $lineCents;
            }

            if ($totalCents <= 0) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'This Goods Receipt has no positive accepted inventory value to recognize in Finance.',
                ]);
            }

            $entryDate = Carbon::parse($receipt->receipt_date)->toDateString();

            $fiscalYears = FiscalYear::query()
                ->where('status', FiscalYear::STATUS_OPEN)
                ->whereDate('starts_on', '<=', $entryDate)
                ->whereDate('ends_on', '>=', $entryDate)
                ->lockForUpdate()
                ->get();

            if ($fiscalYears->count() !== 1) {
                throw ValidationException::withMessages([
                    'fiscal_year_id' => 'Exactly one open fiscal year must contain the Goods Receipt date before its accounting entry can be created.',
                ]);
            }

            $fiscalYear = $fiscalYears->first();

            $inventoryAccount = $this->findRequiredAccount(
                self::INVENTORY_ASSET_SUBTYPE,
                ChartOfAccount::TYPE_ASSET,
                'Inventory Asset',
            );

            $grniAccount = $this->findRequiredAccount(
                self::GRNI_SUBTYPE,
                ChartOfAccount::TYPE_LIABILITY,
                'Goods Received Not Invoiced (GRNI)',
            );

            $amount = $this->formatCents($totalCents);

            return app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $entryDate,
                'description' => 'Inventory received - Goods Receipt '.$receipt->receipt_number,
                'reference' => $receipt->receipt_number,
                'source_type' => 'goods_receipt',
                'source_id' => $receipt->id,
                'lines' => [
                    [
                        'chart_of_account_id' => $inventoryAccount->id,
                        'description' => 'Accepted inventory received - '.$receipt->receipt_number,
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $grniAccount->id,
                        'description' => 'Goods received not yet invoiced - '.$receipt->receipt_number,
                        'debit' => '0.00',
                        'credit' => $amount,
                    ],
                ],
            ]);
        }, attempts: 5);
    }

    private function findRequiredAccount(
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
                'chart_of_accounts' => "Finance requires exactly one active, postable {$label} account with account subtype '{$subtype}' and account type '{$accountType}'.",
            ]);
        }

        return $accounts->first();
    }

    private function toMilliunits(string|int|float $quantity): int
    {
        return (int) round(((float) $quantity) * 1000);
    }

    private function formatCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad(
            (string) ($amount % 100),
            2,
            '0',
            STR_PAD_LEFT,
        );
    }
}

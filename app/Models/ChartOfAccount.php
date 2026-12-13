<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChartOfAccount extends Model
{
    public const TYPE_ASSET = 'asset';
    public const TYPE_LIABILITY = 'liability';
    public const TYPE_EQUITY = 'equity';
    public const TYPE_REVENUE = 'revenue';
    public const TYPE_EXPENSE = 'expense';

    public const TYPES = [
        self::TYPE_ASSET,
        self::TYPE_LIABILITY,
        self::TYPE_EQUITY,
        self::TYPE_REVENUE,
        self::TYPE_EXPENSE,
    ];

    public const NORMAL_DEBIT = 'debit';
    public const NORMAL_CREDIT = 'credit';

    public const NORMAL_BALANCES = [
        self::NORMAL_DEBIT,
        self::NORMAL_CREDIT,
    ];

    public const STATEMENT_CLASSIFICATIONS = [
        'asset',
        'liability',
        'equity',
        'revenue',
        'expense',
    ];

    protected $fillable = [
        'code',
        'name',
        'account_type',
        'account_subtype',
        'parent_id',
        'is_group',
        'normal_balance',
        'statement_classification',
        'is_control_account',
        'is_contra_account',
        'allow_manual_entries',
        'is_reconcilable',
        'requires_cost_center',
        'is_cash_account',
        'cash_flow_category',
        'is_active',
        'description',
    ];

    protected $attributes = [
        'is_group' => false,
        'normal_balance' => 'debit',
        'is_control_account' => false,
        'is_contra_account' => false,
        'allow_manual_entries' => true,
        'is_reconcilable' => false,
        'requires_cost_center' => false,
        'is_cash_account' => false,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'is_control_account' => 'boolean',
            'is_contra_account' => 'boolean',
            'allow_manual_entries' => 'boolean',
            'is_reconcilable' => 'boolean',
            'requires_cost_center' => 'boolean',
            'is_cash_account' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('code');
    }

    public function journalEntryLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function isPostable(): bool
    {
        return $this->is_active && ! $this->is_group;
    }

    public function hasPostedTransactions(): bool
    {
        return $this->journalEntryLines()
            ->whereHas('journalEntry', fn ($query) => $query->where('status', 'posted'))
            ->exists();
    }

    public static function suggestedNormalBalance(
        string $accountType,
        bool $isContra = false,
    ): string {
        $normal = match ($accountType) {
            self::TYPE_ASSET,
            self::TYPE_EXPENSE => self::NORMAL_DEBIT,

            self::TYPE_LIABILITY,
            self::TYPE_EQUITY,
            self::TYPE_REVENUE => self::NORMAL_CREDIT,

            default => throw new \InvalidArgumentException(
                "Unsupported account type: {$accountType}"
            ),
        };

        if ($isContra) {
            return $normal === self::NORMAL_DEBIT
                ? self::NORMAL_CREDIT
                : self::NORMAL_DEBIT;
        }

        return $normal;
    }

    public function normalBalanceIsConsistent(): bool
    {
        return $this->normal_balance === self::suggestedNormalBalance(
            $this->account_type,
            $this->is_contra_account,
        );
    }
}

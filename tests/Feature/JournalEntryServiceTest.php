<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\JournalEntryService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class JournalEntryServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fiscalYear(User $actor, array $overrides = []): FiscalYear
    {
        $year = FiscalYear::query()->create(array_replace([
            'name' => 'FY 2026',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $actor->id,
        ], $overrides));

        if ($year->status === FiscalYear::STATUS_OPEN) {
            app(\App\Services\AccountingPeriodService::class)
                ->generateForFiscalYear($year, $actor);
        }

        return $year;
    }

    private function account(
        string $code,
        string $name,
        string $type,
    ): ChartOfAccount {
        return ChartOfAccount::query()->create([
            'code' => $code,
            'name' => $name,
            'account_type' => $type,
            'is_group' => false,
            'is_active' => true,
        ]);
    }

    private function journalData(
        FiscalYear $fiscalYear,
        ChartOfAccount $debitAccount,
        ChartOfAccount $creditAccount,
        array $overrides = [],
    ): array {
        return array_replace([
            'fiscal_year_id' => $fiscalYear->id,
            'entry_date' => '2026-06-15',
            'description' => 'Opening cash journal',
            'reference' => 'TEST-001',
            'lines' => [
                [
                    'chart_of_account_id' => $debitAccount->id,
                    'description' => 'Cash received',
                    'debit' => '1000.00',
                    'credit' => '0.00',
                ],
                [
                    'chart_of_account_id' => $creditAccount->id,
                    'description' => 'Capital contribution',
                    'debit' => '0.00',
                    'credit' => '1000.00',
                ],
            ],
        ], $overrides);
    }

    private function setupJournalAccounts(): array
    {
        return [
            $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET),
            $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY),
        ];
    }

    public function test_creator_can_create_a_journal_draft_with_lines(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        $entry = app(JournalEntryService::class)->createDraft(
            $actor,
            $this->journalData($fiscalYear, $cash, $capital),
        );

        $this->assertSame(JournalEntry::STATUS_DRAFT, $entry->status);
        $this->assertSame($actor->id, $entry->created_by);
        $this->assertStringStartsWith('JE-', $entry->entry_number);
        $this->assertCount(2, $entry->lines);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.journal_entry.created',
            'module' => 'Finance Management',
            'subject_type' => JournalEntry::class,
            'subject_id' => $entry->id,
            'causer_id' => $actor->id,
        ]);
    }

    public function test_unbalanced_journal_cannot_be_submitted(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        $data = $this->journalData($fiscalYear, $cash, $capital);
        $data['lines'][1]['credit'] = '900.00';

        $entry = app(JournalEntryService::class)->createDraft($actor, $data);

        try {
            app(JournalEntryService::class)->submit($entry, $actor);
            $this->fail('An unbalanced journal must not be submitted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('lines', $exception->errors());
        }

        $this->assertDatabaseHas('journal_entries', [
            'id' => $entry->id,
            'status' => JournalEntry::STATUS_DRAFT,
        ]);
    }

    public function test_same_account_cannot_be_used_on_both_debit_and_credit_sides(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        $data = $this->journalData($fiscalYear, $cash, $capital);

        // Put the debit account on a credit line as well.
        $data['lines'][1]['chart_of_account_id'] = $cash->id;

        try {
            app(JournalEntryService::class)->createDraft($actor, $data);
            $this->fail('The same account must not be used on both debit and credit sides.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'lines.1.chart_of_account_id',
                $exception->errors(),
            );
        }

        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_entry_lines', 0);
    }

    public function test_journal_line_cannot_have_both_debit_and_credit(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        $data = $this->journalData($fiscalYear, $cash, $capital);
        $data['lines'][0]['credit'] = '100.00';

        try {
            app(JournalEntryService::class)->createDraft($actor, $data);
            $this->fail('A journal line cannot have debit and credit together.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('lines.0.debit', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_only_another_user_can_approve_and_approved_entry_can_be_posted(): void
    {
        $creator = User::factory()->create();
        $approver = User::factory()->create();
        $fiscalYear = $this->fiscalYear($creator);
        [$cash, $capital] = $this->setupJournalAccounts();
        $service = app(JournalEntryService::class);

        $entry = $service->createDraft(
            $creator,
            $this->journalData($fiscalYear, $cash, $capital),
        );

        $entry = $service->submit($entry, $creator);
        $this->assertSame(JournalEntry::STATUS_SUBMITTED, $entry->status);

        try {
            $service->approve($entry, $creator);
            $this->fail('The creator must not approve their own journal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('approval', $exception->errors());
        }

        $entry = $service->approve($entry, $approver);
        $this->assertSame(JournalEntry::STATUS_APPROVED, $entry->status);
        $this->assertSame($approver->id, $entry->approved_by);

        $entry = $service->post($entry, $approver);
        $this->assertSame(JournalEntry::STATUS_POSTED, $entry->status);
        $this->assertSame($approver->id, $entry->posted_by);
        $this->assertNotNull($entry->posted_at);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.journal_entry.posted',
            'subject_id' => $entry->id,
            'causer_id' => $approver->id,
        ]);
    }

    public function test_journal_date_must_be_inside_an_open_fiscal_year(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        try {
            app(JournalEntryService::class)->createDraft(
                $actor,
                $this->journalData($fiscalYear, $cash, $capital, [
                    'entry_date' => '2027-01-01',
                ]),
            );

            $this->fail('An entry outside the fiscal year must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_closed_fiscal_year_rejects_new_journal_entries(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor, [
            'status' => FiscalYear::STATUS_CLOSED,
        ]);
        [$cash, $capital] = $this->setupJournalAccounts();

        try {
            app(JournalEntryService::class)->createDraft(
                $actor,
                $this->journalData($fiscalYear, $cash, $capital),
            );

            $this->fail('A closed fiscal year must reject new entries.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('fiscal_year_id', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_closed_accounting_period_rejects_new_journal_drafts(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->where('period_number', 6)
            ->update(['status' => AccountingPeriod::STATUS_CLOSED]);

        try {
            app(JournalEntryService::class)->createDraft(
                $actor,
                $this->journalData($fiscalYear, $cash, $capital),
            );

            $this->fail('A closed accounting period must reject new journal drafts.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_locked_accounting_period_rejects_new_journal_drafts(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->where('period_number', 6)
            ->update(['status' => AccountingPeriod::STATUS_LOCKED]);

        try {
            app(JournalEntryService::class)->createDraft(
                $actor,
                $this->journalData($fiscalYear, $cash, $capital),
            );

            $this->fail('A locked accounting period must reject new journal drafts.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_closed_accounting_period_rejects_journal_submission(): void
    {
        $creator = User::factory()->create();
        $fiscalYear = $this->fiscalYear($creator);
        [$cash, $capital] = $this->setupJournalAccounts();
        $service = app(JournalEntryService::class);

        $entry = $service->createDraft(
            $creator,
            $this->journalData($fiscalYear, $cash, $capital),
        );

        AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->where('period_number', 6)
            ->update(['status' => AccountingPeriod::STATUS_CLOSED]);

        try {
            $service->submit($entry, $creator);
            $this->fail('A journal in a closed period must not be submitted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }

        $this->assertSame(JournalEntry::STATUS_DRAFT, $entry->fresh()->status);
    }

    public function test_locked_accounting_period_rejects_journal_approval(): void
    {
        $creator = User::factory()->create();
        $approver = User::factory()->create();
        $fiscalYear = $this->fiscalYear($creator);
        [$cash, $capital] = $this->setupJournalAccounts();
        $service = app(JournalEntryService::class);

        $entry = $service->createDraft(
            $creator,
            $this->journalData($fiscalYear, $cash, $capital),
        );
        $entry = $service->submit($entry, $creator);

        AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->where('period_number', 6)
            ->update(['status' => AccountingPeriod::STATUS_LOCKED]);

        try {
            $service->approve($entry, $approver);
            $this->fail('A journal in a locked period must not be approved.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }

        $this->assertSame(JournalEntry::STATUS_SUBMITTED, $entry->fresh()->status);
    }

    public function test_closed_accounting_period_rejects_journal_posting(): void
    {
        $creator = User::factory()->create();
        $approver = User::factory()->create();
        $fiscalYear = $this->fiscalYear($creator);
        [$cash, $capital] = $this->setupJournalAccounts();
        $service = app(JournalEntryService::class);

        $entry = $service->createDraft(
            $creator,
            $this->journalData($fiscalYear, $cash, $capital),
        );
        $entry = $service->submit($entry, $creator);
        $entry = $service->approve($entry, $approver);

        AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->where('period_number', 6)
            ->update(['status' => AccountingPeriod::STATUS_CLOSED]);

        try {
            $service->post($entry, $approver);
            $this->fail('A journal in a closed period must not be posted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }

        $this->assertSame(JournalEntry::STATUS_APPROVED, $entry->fresh()->status);
    }

    public function test_closed_accounting_period_rejects_journal_reversal(): void
    {
        $creator = User::factory()->create();
        $approver = User::factory()->create();
        $fiscalYear = $this->fiscalYear($creator);
        [$cash, $capital] = $this->setupJournalAccounts();
        $service = app(JournalEntryService::class);

        $original = $service->createDraft(
            $creator,
            $this->journalData($fiscalYear, $cash, $capital),
        );
        $original = $service->submit($original, $creator);
        $original = $service->approve($original, $approver);
        $original = $service->post($original, $approver);

        AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->where('period_number', 7)
            ->update(['status' => AccountingPeriod::STATUS_CLOSED]);

        try {
            $service->reverse($original, $approver, [
                'entry_date' => '2026-07-01',
                'reversal_reason' => 'Test reversal in a closed period',
            ]);

            $this->fail('A reversal must not be created in a closed period.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertSame(JournalEntry::STATUS_POSTED, $original->fresh()->status);
    }

    public function test_group_account_cannot_receive_a_journal_line(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);

        $group = ChartOfAccount::query()->create([
            'code' => '1000',
            'name' => 'Assets',
            'account_type' => ChartOfAccount::TYPE_ASSET,
            'is_group' => true,
            'is_active' => true,
        ]);

        $capital = $this->account(
            '3000',
            'Capital',
            ChartOfAccount::TYPE_EQUITY,
        );

        try {
            app(JournalEntryService::class)->createDraft(
                $actor,
                $this->journalData($fiscalYear, $group, $capital),
            );

            $this->fail('A group account must not receive journal lines.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'lines.0.chart_of_account_id',
                $exception->errors(),
            );
        }

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_reversal_creates_a_new_draft_with_debit_and_credit_swapped(): void
    {
        $creator = User::factory()->create();
        $approver = User::factory()->create();
        $fiscalYear = $this->fiscalYear($creator);
        [$cash, $capital] = $this->setupJournalAccounts();
        $service = app(JournalEntryService::class);

        $original = $service->createDraft(
            $creator,
            $this->journalData($fiscalYear, $cash, $capital),
        );

        $original = $service->submit($original, $creator);
        $original = $service->approve($original, $approver);
        $original = $service->post($original, $approver);

        $reversal = $service->reverse($original, $approver, [
            'entry_date' => '2026-07-01',
            'reversal_reason' => 'Correction of the original entry',
        ]);

        $this->assertSame(JournalEntry::STATUS_POSTED, $original->fresh()->status);
        $this->assertSame(JournalEntry::STATUS_DRAFT, $reversal->status);
        $this->assertSame($original->id, $reversal->reversal_of_id);
        $this->assertSame('journal_reversal', $reversal->source_type);
        $this->assertCount(2, $reversal->lines);

        $this->assertSame('0.00', $reversal->lines[0]->debit);
        $this->assertSame('1000.00', $reversal->lines[0]->credit);
        $this->assertSame('1000.00', $reversal->lines[1]->debit);
        $this->assertSame('0.00', $reversal->lines[1]->credit);
    }

    public function test_original_journal_cannot_be_reversed_twice(): void
    {
        $creator = User::factory()->create();
        $approver = User::factory()->create();
        $fiscalYear = $this->fiscalYear($creator);
        [$cash, $capital] = $this->setupJournalAccounts();
        $service = app(JournalEntryService::class);

        $original = $service->createDraft(
            $creator,
            $this->journalData($fiscalYear, $cash, $capital),
        );

        $original = $service->submit($original, $creator);
        $original = $service->approve($original, $approver);
        $original = $service->post($original, $approver);

        $service->reverse($original, $approver, [
            'entry_date' => '2026-07-01',
            'reversal_reason' => 'First reversal',
        ]);

        try {
            $service->reverse($original, $approver, [
                'entry_date' => '2026-07-02',
                'reversal_reason' => 'Second reversal',
            ]);

            $this->fail('An original journal entry can only be reversed once.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('journal_entry', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 2);
    }

    public function test_journal_entry_with_lines_cannot_be_deleted_directly(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        $entry = app(JournalEntryService::class)->createDraft(
            $actor,
            $this->journalData($fiscalYear, $cash, $capital),
        );

        try {
            DB::table('journal_entries')
                ->where('id', $entry->id)
                ->delete();

            $this->fail('A journal entry with accounting lines must not be deleted.');
        } catch (QueryException $exception) {
            $this->assertDatabaseHas('journal_entries', [
                'id' => $entry->id,
                'status' => JournalEntry::STATUS_DRAFT,
            ]);

            $this->assertDatabaseCount('journal_entry_lines', 2);
        }
    }



    public function test_database_rejects_duplicate_journal_source_reference(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        [$cash, $capital] = $this->setupJournalAccounts();

        $entry = app(JournalEntryService::class)->createDraft(
            $actor,
            $this->journalData($fiscalYear, $cash, $capital, [
                'source_type' => 'fee_payment',
                'source_id' => 987654,
            ]),
        );

        try {
            DB::table('journal_entries')->insert([
                'entry_number' => 'JE-DUPLICATE-TEST',
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => '2026-06-15',
                'description' => 'Attempted duplicate source journal',
                'source_type' => 'fee_payment',
                'source_id' => 987654,
                'status' => JournalEntry::STATUS_DRAFT,
                'created_by' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->fail('The database must reject duplicate source references.');
        } catch (QueryException $exception) {
            $this->assertDatabaseCount('journal_entries', 1);

            $this->assertDatabaseHas('journal_entries', [
                'id' => $entry->id,
                'source_type' => 'fee_payment',
                'source_id' => 987654,
            ]);
        }
    }


    public function test_simple_transfer_creates_balanced_draft_with_sequential_reference(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);

        $cash = $this->account('981001', 'Cash Account', ChartOfAccount::TYPE_ASSET);
        $bank = $this->account('981002', 'Bank Account', ChartOfAccount::TYPE_ASSET);

        $service = app(JournalEntryService::class);

        $data = [
            'fiscal_year_id' => $fiscalYear->id,
            'entry_date' => '2026-06-15',
            'description' => 'Cash deposited into bank',
            'from_account_id' => $cash->id,
            'to_account_id' => $bank->id,
            'amount' => '2500.00',
        ];

        $first = $service->createTransferDraft($actor, $data);

        $this->assertSame(JournalEntry::STATUS_DRAFT, $first->status);
        $this->assertSame('TR-2026-0001', $first->reference);
        $this->assertStringStartsWith('JE-', $first->entry_number);
        $this->assertCount(2, $first->lines);

        $debitLine = $first->lines->firstWhere('chart_of_account_id', $bank->id);
        $creditLine = $first->lines->firstWhere('chart_of_account_id', $cash->id);

        $this->assertNotNull($debitLine);
        $this->assertNotNull($creditLine);
        $this->assertSame('2500.00', $debitLine->debit);
        $this->assertSame('0.00', $debitLine->credit);
        $this->assertSame('0.00', $creditLine->debit);
        $this->assertSame('2500.00', $creditLine->credit);

        $this->assertSame(
            '2500.00',
            number_format((float) $first->lines->sum('debit'), 2, '.', ''),
        );
        $this->assertSame(
            '2500.00',
            number_format((float) $first->lines->sum('credit'), 2, '.', ''),
        );

        $second = $service->createTransferDraft($actor, array_replace(
            $data,
            ['description' => 'Second cash transfer'],
        ));

        $this->assertSame('TR-2026-0002', $second->reference);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.journal_entry.created',
            'subject_type' => JournalEntry::class,
            'subject_id' => $first->id,
            'causer_id' => $actor->id,
        ]);
    }

    public function test_simple_transfer_rejects_same_account(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);
        $cash = $this->account('1000', 'Cash Account', ChartOfAccount::TYPE_ASSET);

        try {
            app(JournalEntryService::class)->createTransferDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => '2026-06-15',
                'description' => 'Invalid self transfer',
                'from_account_id' => $cash->id,
                'to_account_id' => $cash->id,
                'amount' => '100.00',
            ]);

            $this->fail('A transfer between the same account must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('to_account_id', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_entry_lines', 0);
    }

    public function test_simple_transfer_rejects_zero_or_negative_amount(): void
    {
        $actor = User::factory()->create();
        $fiscalYear = $this->fiscalYear($actor);

        $cash = $this->account('981001', 'Cash Account', ChartOfAccount::TYPE_ASSET);
        $bank = $this->account('981002', 'Bank Account', ChartOfAccount::TYPE_ASSET);

        foreach (['0.00', '-10.00'] as $amount) {
            try {
                app(JournalEntryService::class)->createTransferDraft($actor, [
                    'fiscal_year_id' => $fiscalYear->id,
                    'entry_date' => '2026-06-15',
                    'description' => 'Invalid transfer amount',
                    'from_account_id' => $cash->id,
                    'to_account_id' => $bank->id,
                    'amount' => $amount,
                ]);

                $this->fail("Transfer amount {$amount} must be rejected.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('amount', $exception->errors());
            }
        }

        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_entry_lines', 0);
    }

}

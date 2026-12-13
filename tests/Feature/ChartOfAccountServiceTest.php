<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Services\ChartOfAccountService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ChartOfAccountServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function accountData(array $overrides = []): array
    {
        return array_replace([
            'code' => '99000',
            'name' => 'Assets',
            'account_type' => ChartOfAccount::TYPE_ASSET,
            'account_subtype' => 'Current Assets',
            'parent_id' => null,
            'is_group' => true,
            'is_active' => true,
            'description' => 'Main asset account',
        ], $overrides);
    }

    public function test_admin_can_create_a_group_account(): void
    {
        $actor = User::factory()->create();

        $account = app(ChartOfAccountService::class)->create(
            $actor,
            $this->accountData(),
        );

        $this->assertMatchesRegularExpression('/^1[0-9]{3}$/', $account->code);
        $this->assertSame('Assets', $account->name);
        $this->assertTrue($account->is_group);
        $this->assertTrue($account->is_active);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.chart_of_account.created',
            'module' => 'Finance Management',
            'subject_type' => ChartOfAccount::class,
            'subject_id' => $account->id,
            'causer_id' => $actor->id,
        ]);
    }

    public function test_child_account_can_be_created_under_active_group_of_same_type(): void
    {
        $actor = User::factory()->create();
        $service = app(ChartOfAccountService::class);

        $parent = $service->create($actor, $this->accountData());

        $child = $service->create($actor, $this->accountData([
            'code' => '99010',
            'name' => 'Cash in Hand',
            'parent_id' => $parent->id,
            'is_group' => false,
        ]));

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertTrue($child->isPostable());
        $this->assertSame($parent->id, $child->parent->id);
    }

    public function test_child_account_cannot_use_a_different_account_type(): void
    {
        $actor = User::factory()->create();
        $service = app(ChartOfAccountService::class);

        $parent = $service->create($actor, $this->accountData());

        $countBefore = ChartOfAccount::query()->count();

        try {
            $service->create($actor, $this->accountData([
                'code' => '99200',
                'name' => 'Payables',
                'account_type' => ChartOfAccount::TYPE_LIABILITY,
                'parent_id' => $parent->id,
                'is_group' => false,
            ]));

            $this->fail('A child must have the same account type as its parent.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertSame($countBefore, ChartOfAccount::query()->count());
    }

    public function test_child_account_cannot_be_created_under_a_non_group_account(): void
    {
        $actor = User::factory()->create();
        $service = app(ChartOfAccountService::class);

        $parent = $service->create($actor, $this->accountData([
            'code' => '99010',
            'name' => 'Cash in Hand',
            'is_group' => false,
        ]));

        $countBefore = ChartOfAccount::query()->count();

        try {
            $service->create($actor, $this->accountData([
                'code' => '99011',
                'name' => 'Main Cash',
                'parent_id' => $parent->id,
                'is_group' => false,
            ]));

            $this->fail('A non-group account cannot be a parent.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertSame($countBefore, ChartOfAccount::query()->count());
    }

    public function test_account_codes_are_generated_sequentially_and_ignore_submitted_codes(): void
    {
        $actor = User::factory()->create();
        $service = app(ChartOfAccountService::class);

        $first = $service->create($actor, $this->accountData([
            'code' => '1001',
        ]));

        $second = $service->create($actor, $this->accountData([
            'code' => $first->code,
            'name' => 'Second Asset Account',
        ]));

        $this->assertMatchesRegularExpression('/^1[0-9]{3}$/', $first->code);
        $this->assertMatchesRegularExpression('/^1[0-9]{3}$/', $second->code);
        $this->assertNotSame($first->code, $second->code);
        $this->assertSame(1, (int) substr($first->code, 0, 1));
    }

    public function test_account_code_prefix_matches_account_type(): void
    {
        $actor = User::factory()->create();
        $service = app(ChartOfAccountService::class);

        $cases = [
            ChartOfAccount::TYPE_ASSET => '1',
            ChartOfAccount::TYPE_LIABILITY => '2',
            ChartOfAccount::TYPE_EQUITY => '3',
            ChartOfAccount::TYPE_REVENUE => '4',
            ChartOfAccount::TYPE_EXPENSE => '5',
        ];

        foreach ($cases as $type => $prefix) {
            $account = $service->create($actor, $this->accountData([
                'account_type' => $type,
                'name' => ucfirst($type) . ' test account',
                'is_group' => false,
            ]));

            $this->assertSame($prefix, substr($account->code, 0, 1));
            $this->assertMatchesRegularExpression('/^[1-5][0-9]{3}$/', $account->code);
        }
    }

    public function test_existing_account_code_is_preserved_when_updated(): void
    {
        $actor = User::factory()->create();
        $service = app(ChartOfAccountService::class);

        $account = $service->create($actor, $this->accountData());
        $originalCode = $account->code;

        $updated = $service->update($account, $actor, $this->accountData([
            'code' => '9999',
            'name' => 'Updated Asset Group',
        ]));

        $this->assertSame($originalCode, $updated->code);
        $this->assertSame('Updated Asset Group', $updated->name);
    }

    public function test_cash_account_must_be_an_asset_account(): void
    {
        $actor = User::factory()->create();
        $countBefore = ChartOfAccount::query()->count();

        try {
            app(ChartOfAccountService::class)->create(
                $actor,
                $this->accountData([
                    'code' => '99200',
                    'name' => 'Cash Liability',
                    'account_type' => ChartOfAccount::TYPE_LIABILITY,
                    'is_group' => false,
                    'is_cash_account' => true,
                ]),
            );

            $this->fail('A liability account cannot be marked as cash.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_cash_account', $exception->errors());
        }

        $this->assertSame($countBefore, ChartOfAccount::query()->count());
    }

    public function test_cash_account_cannot_have_a_counter_account_category(): void
    {
        $actor = User::factory()->create();
        $countBefore = ChartOfAccount::query()->count();

        try {
            app(ChartOfAccountService::class)->create(
                $actor,
                $this->accountData([
                    'code' => '99010',
                    'name' => 'Main Bank',
                    'is_group' => false,
                    'is_cash_account' => true,
                    'cash_flow_category' => 'operating',
                ]),
            );

            $this->fail('A cash account cannot have a counter-account category.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cash_flow_category', $exception->errors());
        }

        $this->assertSame($countBefore, ChartOfAccount::query()->count());
    }

    public function test_non_cash_account_can_have_a_cash_flow_category(): void
    {
        $actor = User::factory()->create();

        $account = app(ChartOfAccountService::class)->create(
            $actor,
            $this->accountData([
                'code' => '4100',
                'name' => 'Tuition Revenue',
                'account_type' => ChartOfAccount::TYPE_REVENUE,
                'is_group' => false,
                'cash_flow_category' => 'operating',
            ]),
        );

        $this->assertFalse($account->is_cash_account);
        $this->assertSame('operating', $account->cash_flow_category);
    }

    public function test_existing_cash_account_cannot_receive_category_during_update(): void
    {
        $actor = User::factory()->create();
        $service = app(ChartOfAccountService::class);

        $account = $service->create(
            $actor,
            $this->accountData([
                'code' => '99010',
                'name' => 'Main Cash',
                'is_group' => false,
                'is_cash_account' => true,
            ]),
        );

        try {
            $service->update(
                $account,
                $actor,
                $this->accountData([
                    'code' => '99010',
                    'name' => 'Main Cash',
                    'is_group' => false,
                    'cash_flow_category' => 'operating',
                ]),
            );

            $this->fail('An existing cash account must not receive a counter-account category.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cash_flow_category', $exception->errors());
        }

        $this->assertDatabaseHas('chart_of_accounts', [
            'id' => $account->id,
            'is_cash_account' => true,
            'cash_flow_category' => null,
        ]);
    }

}

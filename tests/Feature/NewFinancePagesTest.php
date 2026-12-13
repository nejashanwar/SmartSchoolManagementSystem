<?php

namespace Tests\Feature;

use App\Filament\Pages\RevenueManagement;
use App\Filament\Pages\LoanManagement;
use App\Filament\Pages\InvoicePaymentCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewFinancePagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeFinanceUser(bool $withPermission = true): User
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->assignRole(Role::findOrCreate('CASHIER', 'web'));

        if ($withPermission) {
            $user->givePermissionTo(
                Permission::findOrCreate('ViewAny:FinanceManagement', 'web')
            );
        }

        $this->actingAs($user);

        return $user;
    }

    public function test_authorized_user_can_open_all_three_new_finance_pages(): void
    {
        $this->makeFinanceUser();

        $this->get(route('filament.admin.pages.revenue-management'))
            ->assertOk();

        $this->get(route('filament.admin.pages.loan-management'))
            ->assertOk();

        $this->get(route('filament.admin.pages.invoice-payment-collection'))
            ->assertOk();
    }

    public function test_user_without_finance_permission_cannot_open_new_pages(): void
    {
        $this->makeFinanceUser(false);

        $this->get(route('filament.admin.pages.revenue-management'))
            ->assertForbidden();

        $this->get(route('filament.admin.pages.loan-management'))
            ->assertForbidden();

        $this->get(route('filament.admin.pages.invoice-payment-collection'))
            ->assertForbidden();
    }

    public function test_revenue_management_accepts_only_its_five_tabs(): void
    {
        $this->makeFinanceUser();

        Livewire::test(RevenueManagement::class)
            ->assertSet('activeTab', 'rental-income')
            ->call('setTab', 'grants-donations')
            ->assertSet('activeTab', 'grants-donations')
            ->call('setTab', 'learning-materials')
            ->assertSet('activeTab', 'learning-materials')
            ->call('setTab', 'transport')
            ->assertSet('activeTab', 'transport')
            ->call('setTab', 'other-student-fees')
            ->assertSet('activeTab', 'other-student-fees')
            ->call('setTab', 'invalid-tab')
            ->assertSet('activeTab', 'other-student-fees');
    }

    public function test_loan_management_accepts_only_its_four_tabs(): void
    {
        $this->makeFinanceUser();

        Livewire::test(LoanManagement::class)
            ->assertSet('activeTab', 'loan-registration')
            ->call('setTab', 'loan-disbursement')
            ->assertSet('activeTab', 'loan-disbursement')
            ->call('setTab', 'loan-repayment')
            ->assertSet('activeTab', 'loan-repayment')
            ->call('setTab', 'interest-management')
            ->assertSet('activeTab', 'interest-management')
            ->call('setTab', 'invalid-tab')
            ->assertSet('activeTab', 'interest-management');
    }

    public function test_invoice_payment_collection_accepts_only_its_four_tabs(): void
    {
        $this->makeFinanceUser();

        Livewire::test(InvoicePaymentCollection::class)
            ->assertSet('activeTab', 'invoice-management')
            ->call('setTab', 'receipt-management')
            ->assertSet('activeTab', 'receipt-management')
            ->call('setTab', 'payment-collection')
            ->assertSet('activeTab', 'payment-collection')
            ->call('setTab', 'outstanding-balances')
            ->assertSet('activeTab', 'outstanding-balances')
            ->call('setTab', 'invalid-tab')
            ->assertSet('activeTab', 'outstanding-balances');
    }
}

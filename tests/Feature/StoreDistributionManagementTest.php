<?php

namespace Tests\Feature;

use App\Filament\Pages\StoreDistributionManagement;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StoreDistributionManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makePageUser(): User
    {
        $user = User::factory()->create();

        $user->givePermissionTo(
            Permission::findOrCreate('ViewAny:StoreDistribution', 'web'),
            Permission::findOrCreate('Create:StoreDistribution', 'web'),
        );

        $this->actingAs($user);

        return $user;
    }

    private function makeInventory(): array
    {
        $store = Store::query()->create([
            'code' => 'PAGE-DIST-STORE',
            'name' => 'Page Distribution Store',
            'status' => 'active',
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'PAGE-DIST-CAT',
            'name' => 'Page Distribution Category',
            'is_active' => true,
        ]);

        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'PAGE-DIST-ITEM',
            'name' => 'Page Distribution Item',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'consumable',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        return compact('store', 'item');
    }

    private function validDistributionData(array $inventory): array
    {
        return [
            'recipient_type' => 'other',
            'recipient_name' => 'Test Recipient',
            'recipient_reference' => 'REF-001',
            'recipient_details' => 'Test recipient details',
            'store_id' => $inventory['store']->id,
            'purpose' => 'Distribution page test',
            'notes' => 'Test notes',
            'items' => [
                [
                    'inventory_item_id' => $inventory['item']->id,
                    'quantity' => '2.000',
                    'unit_cost' => '10.50',
                    'notes' => 'Test item notes',
                ],
            ],
        ];
    }

    public function test_user_without_create_permission_cannot_create_distribution_draft(): void
    {
        $user = User::factory()->create();

        $user->givePermissionTo(
            Permission::findOrCreate('ViewAny:StoreDistribution', 'web')
        );

        $this->actingAs($user);

        Livewire::test(StoreDistributionManagement::class)
            ->call('createDistributionDraft')
            ->assertForbidden();
    }

    public function test_distribution_form_requires_teacher_selection(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);
        $data['recipient_type'] = 'teacher';
        $data['recipient_user_id'] = null;
        unset($data['recipient_name']);

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.recipient_user_id' => 'required_if',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }

    public function test_valid_form_creates_draft_without_reducing_stock(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasNoErrors()
            ->assertSet('activeTab', 'history');

        $this->assertDatabaseHas('distributions', [
            'recipient_type' => 'other',
            'recipient_name' => 'Test Recipient',
            'store_id' => $inventory['store']->id,
            'purpose' => 'Distribution page test',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('distribution_items', [
            'inventory_item_id' => $inventory['item']->id,
            'quantity' => '2.000',
            'unit_cost' => '10.50',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_distribution_form_rejects_inactive_store(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $inventory['store']->update(['status' => 'inactive']);

        $data = $this->validDistributionData($inventory);

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.store_id',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }

    public function test_distribution_form_rejects_inactive_inventory_item(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $inventory['item']->update(['is_active' => false]);

        $data = $this->validDistributionData($inventory);

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.items',
            ]);

        $this->assertDatabaseCount('distributions', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_distribution_form_rejects_duplicate_inventory_items(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);
        $data['items'][] = $data['items'][0];

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.items.1.inventory_item_id',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }


    public function test_distribution_form_rejects_zero_quantity(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);
        $data['items'][0]['quantity'] = '0';

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.items.0.quantity',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }

    public function test_distribution_form_rejects_negative_unit_cost(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);
        $data['items'][0]['unit_cost'] = '-1.00';

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.items.0.unit_cost',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }

    public function test_distribution_form_requires_purpose(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);
        $data['purpose'] = '';

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.purpose',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }

    public function test_department_recipient_requires_department_name(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);
        $data['recipient_type'] = 'department';
        $data['department_name'] = null;
        unset($data['recipient_name']);

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.department_name',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }

    public function test_distribution_form_requires_at_least_one_item(): void
    {
        $this->makePageUser();
        $inventory = $this->makeInventory();

        $data = $this->validDistributionData($inventory);
        $data['items'] = [];

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData', $data)
            ->call('createDistributionDraft')
            ->assertHasErrors([
                'distributionData.items',
            ]);

        $this->assertDatabaseCount('distributions', 0);
    }


    public function test_changing_recipient_type_clears_unrelated_recipient_fields(): void
    {
        $this->makePageUser();

        Livewire::test(StoreDistributionManagement::class)
            ->set('distributionData.recipient_user_id', 10)
            ->set('distributionData.recipient_student_id', 20)
            ->set('distributionData.recipient_section_id', 30)
            ->set('distributionData.department_name', 'Science')
            ->set('distributionData.recipient_name', 'External Recipient')
            ->set('distributionData.recipient_type', 'student')
            ->assertSet('distributionData.recipient_user_id', null)
            ->assertSet('distributionData.recipient_student_id', 20)
            ->assertSet('distributionData.recipient_section_id', null)
            ->assertSet('distributionData.department_name', null)
            ->assertSet('distributionData.recipient_name', null)
            ->set('distributionData.recipient_type', 'department')
            ->assertSet('distributionData.recipient_user_id', null)
            ->assertSet('distributionData.recipient_student_id', null)
            ->assertSet('distributionData.recipient_section_id', null)
            ->assertSet('distributionData.department_name', null)
            ->assertSet('distributionData.recipient_name', null);
    }

}

<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\PurchaseRequestService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseRequestServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeInventory(): array
    {
        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'PR-CAT-01',
            'name' => 'Purchase Request Test Category',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'PR-ITEM-01',
            'name' => 'Exercise Book',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'consumable',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        return compact('unit', 'category', 'item');
    }

    private function requestData(array $inventory): array
    {
        return [
            'request_date' => now()->toDateString(),
            'required_by' => now()->addDays(7)->toDateString(),
            'purpose' => 'School classroom supplies',
            'notes' => 'Purchase request test',
            'items' => [
                [
                    'inventory_item_id' => $inventory['item']->id,
                    'measurement_unit_id' => $inventory['unit']->id,
                    'quantity' => '25.000',
                    'estimated_unit_cost' => '12.50',
                    'notes' => 'For classroom use',
                ],
            ],
        ];
    }

    public function test_request_number_is_generated_and_item_snapshots_are_saved(): void
    {
        $inventory = $this->makeInventory();
        $actor = User::factory()->create();
        $service = app(PurchaseRequestService::class);

        $first = $service->createDraft($actor, $this->requestData($inventory));
        $second = $service->createDraft($actor, $this->requestData($inventory));

        $this->assertSame('PR-0001', $first->request_number);
        $this->assertSame('PR-0002', $second->request_number);
        $this->assertSame(PurchaseRequest::STATUS_DRAFT, $first->status);

        $this->assertDatabaseHas('purchase_request_items', [
            'purchase_request_id' => $first->id,
            'inventory_item_id' => $inventory['item']->id,
            'item_name' => 'Exercise Book',
            'measurement_unit_id' => $inventory['unit']->id,
            'unit_name' => 'pc',
            'quantity' => '25.000',
            'estimated_unit_cost' => '12.50',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.purchase_request.created',
            'subject_type' => PurchaseRequest::class,
            'subject_id' => $first->id,
        ]);
    }

    public function test_request_can_include_an_item_not_yet_in_inventory_catalogue(): void
    {
        $inventory = $this->makeInventory();
        $actor = User::factory()->create();

        $data = $this->requestData($inventory);
        $data['items'] = [[
            'item_name' => 'Special Science Equipment',
            'measurement_unit_id' => $inventory['unit']->id,
            'quantity' => '2.000',
            'estimated_unit_cost' => '1500.00',
        ]];

        $request = app(PurchaseRequestService::class)->createDraft($actor, $data);

        $this->assertDatabaseHas('purchase_request_items', [
            'purchase_request_id' => $request->id,
            'inventory_item_id' => null,
            'item_name' => 'Special Science Equipment',
            'unit_name' => 'pc',
        ]);
    }

    public function test_owner_can_update_only_a_draft_request(): void
    {
        $inventory = $this->makeInventory();
        $actor = User::factory()->create();
        $service = app(PurchaseRequestService::class);

        $request = $service->createDraft($actor, $this->requestData($inventory));

        $data = $this->requestData($inventory);
        $data['purpose'] = 'Updated classroom supplies';
        $data['items'][0]['quantity'] = '40.000';

        $updated = $service->updateDraft($request, $actor, $data);

        $this->assertSame('Updated classroom supplies', $updated->purpose);
        $this->assertDatabaseHas('purchase_request_items', [
            'purchase_request_id' => $request->id,
            'quantity' => '40.000',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.purchase_request.updated',
            'subject_id' => $request->id,
        ]);
    }

    public function test_request_can_be_submitted_and_approved_by_a_different_user(): void
    {
        $inventory = $this->makeInventory();
        $requester = User::factory()->create();
        $approver = User::factory()->create();
        $service = app(PurchaseRequestService::class);

        $request = $service->createDraft($requester, $this->requestData($inventory));
        $submitted = $service->submit($request, $requester);

        $this->assertSame(PurchaseRequest::STATUS_PENDING_APPROVAL, $submitted->status);
        $this->assertNotNull($submitted->submitted_at);

        $approved = $service->approve($submitted, $approver);

        $this->assertSame(PurchaseRequest::STATUS_APPROVED, $approved->status);
        $this->assertSame($approver->id, $approved->approved_by);
        $this->assertNotNull($approved->approved_at);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.purchase_request.submitted',
            'subject_id' => $request->id,
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.purchase_request.approved',
            'subject_id' => $request->id,
        ]);
    }

    public function test_requester_cannot_approve_their_own_request(): void
    {
        $inventory = $this->makeInventory();
        $requester = User::factory()->create();
        $service = app(PurchaseRequestService::class);

        $request = $service->createDraft($requester, $this->requestData($inventory));
        $submitted = $service->submit($request, $requester);

        try {
            $service->approve($submitted, $requester);
            $this->fail('The requester must not approve their own request.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('approval', $exception->errors());
        }

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $request->id,
            'status' => PurchaseRequest::STATUS_PENDING_APPROVAL,
            'approved_by' => null,
        ]);
    }

    public function test_pending_request_can_be_rejected_with_a_reason(): void
    {
        $inventory = $this->makeInventory();
        $requester = User::factory()->create();
        $reviewer = User::factory()->create();
        $service = app(PurchaseRequestService::class);

        $request = $service->createDraft($requester, $this->requestData($inventory));
        $submitted = $service->submit($request, $requester);

        $rejected = $service->reject(
            $submitted,
            $reviewer,
            'The estimated cost requires revision.',
        );

        $this->assertSame(PurchaseRequest::STATUS_REJECTED, $rejected->status);
        $this->assertSame($reviewer->id, $rejected->rejected_by);
        $this->assertNull($rejected->approved_by);
        $this->assertSame(
            'The estimated cost requires revision.',
            $rejected->rejection_reason,
        );

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.purchase_request.rejected',
            'subject_id' => $request->id,
        ]);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $inventory = $this->makeInventory();
        $requester = User::factory()->create();
        $reviewer = User::factory()->create();
        $service = app(PurchaseRequestService::class);

        $request = $service->createDraft($requester, $this->requestData($inventory));
        $submitted = $service->submit($request, $requester);

        try {
            $service->reject($submitted, $reviewer, '   ');
            $this->fail('A rejection reason must be required.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('rejection_reason', $exception->errors());
        }

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $request->id,
            'status' => PurchaseRequest::STATUS_PENDING_APPROVAL,
        ]);
    }

    public function test_owner_can_cancel_a_draft_or_pending_request(): void
    {
        $inventory = $this->makeInventory();
        $actor = User::factory()->create();
        $service = app(PurchaseRequestService::class);

        $draft = $service->createDraft($actor, $this->requestData($inventory));
        $cancelledDraft = $service->cancel($draft, $actor);

        $this->assertSame(PurchaseRequest::STATUS_CANCELLED, $cancelledDraft->status);

        $pending = $service->createDraft($actor, $this->requestData($inventory));
        $submitted = $service->submit($pending, $actor);
        $cancelledPending = $service->cancel($submitted, $actor);

        $this->assertSame(PurchaseRequest::STATUS_CANCELLED, $cancelledPending->status);
    }

    public function test_invalid_inactive_unit_rolls_back_request_creation(): void
    {
        $inventory = $this->makeInventory();
        $actor = User::factory()->create();

        $inactiveUnit = MeasurementUnit::query()->create([
            'name' => 'Inactive Box',
            'symbol' => 'ibox',
            'is_active' => false,
        ]);

        $data = $this->requestData($inventory);
        $data['items'][0]['measurement_unit_id'] = $inactiveUnit->id;

        try {
            app(PurchaseRequestService::class)->createDraft($actor, $data);
            $this->fail('An inactive measurement unit must not be accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.measurement_unit_id', $exception->errors());
        }

        $this->assertDatabaseCount('purchase_requests', 0);
        $this->assertDatabaseCount('purchase_request_items', 0);
        $this->assertDatabaseCount('audit_events', 0);
    }
}

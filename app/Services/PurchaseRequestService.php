<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PurchaseRequestService
{
    public function createDraft(User $actor, array $data): PurchaseRequest
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): PurchaseRequest {
            $request = PurchaseRequest::query()->create([
                'requested_by' => $actor->id,
                'request_date' => $validated['request_date'],
                'required_by' => $validated['required_by'] ?? null,
                'purpose' => $validated['purpose'],
                'notes' => $validated['notes'] ?? null,
                'status' => PurchaseRequest::STATUS_DRAFT,
            ]);

            $this->replaceItems($request, $validated['items']);

            AuditEvent::record(
                'procurement.purchase_request.created',
                $request,
                [
                    'request_number' => $request->request_number,
                    'items_count' => count($validated['items']),
                ],
                causer: $actor,
            );

            return $request->load(['requester', 'items.measurementUnit', 'items.inventoryItem']);
        });
    }

    public function updateDraft(
        PurchaseRequest $purchaseRequest,
        User $actor,
        array $data,
    ): PurchaseRequest {
        $validated = $this->validateData($data);

        return DB::transaction(function () use (
            $purchaseRequest,
            $actor,
            $validated,
        ): PurchaseRequest {
            $request = PurchaseRequest::query()
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);

            $this->ensureOwner($request, $actor);

            if ($request->status !== PurchaseRequest::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft purchase requests can be edited.',
                ]);
            }

            $request->update([
                'request_date' => $validated['request_date'],
                'required_by' => $validated['required_by'] ?? null,
                'purpose' => $validated['purpose'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->replaceItems($request, $validated['items']);

            AuditEvent::record(
                'procurement.purchase_request.updated',
                $request,
                [
                    'request_number' => $request->request_number,
                    'items_count' => count($validated['items']),
                ],
                causer: $actor,
            );

            return $request->load(['requester', 'items.measurementUnit', 'items.inventoryItem']);
        });
    }

    public function submit(PurchaseRequest $purchaseRequest, User $actor): PurchaseRequest
    {
        return DB::transaction(function () use ($purchaseRequest, $actor): PurchaseRequest {
            $request = PurchaseRequest::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);

            $this->ensureOwner($request, $actor);

            if ($request->status !== PurchaseRequest::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft purchase requests can be submitted.',
                ]);
            }

            if ($request->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'A purchase request must contain at least one item.',
                ]);
            }

            $request->update([
                'status' => PurchaseRequest::STATUS_PENDING_APPROVAL,
                'submitted_at' => now(),
            ]);

            AuditEvent::record(
                'procurement.purchase_request.submitted',
                $request,
                ['request_number' => $request->request_number],
                causer: $actor,
            );

            return $request->fresh(['requester', 'items.measurementUnit', 'items.inventoryItem']);
        });
    }

    public function approve(PurchaseRequest $purchaseRequest, User $actor): PurchaseRequest
    {
        return DB::transaction(function () use ($purchaseRequest, $actor): PurchaseRequest {
            $request = PurchaseRequest::query()
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);

            if ($request->status !== PurchaseRequest::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending purchase requests can be approved.',
                ]);
            }

            if ((int) $request->requested_by === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'approval' => 'You cannot approve a purchase request that you created.',
                ]);
            }

            $request->update([
                'status' => PurchaseRequest::STATUS_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            AuditEvent::record(
                'procurement.purchase_request.approved',
                $request,
                [
                    'request_number' => $request->request_number,
                    'requested_by' => $request->requested_by,
                ],
                causer: $actor,
            );

            return $request->fresh(['requester', 'approver', 'items.measurementUnit', 'items.inventoryItem']);
        });
    }

    public function reject(
        PurchaseRequest $purchaseRequest,
        User $actor,
        string $reason,
    ): PurchaseRequest {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 5000) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required and must not exceed 5000 characters.',
            ]);
        }

        return DB::transaction(function () use (
            $purchaseRequest,
            $actor,
            $reason,
        ): PurchaseRequest {
            $request = PurchaseRequest::query()
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);

            if ($request->status !== PurchaseRequest::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending purchase requests can be rejected.',
                ]);
            }

            if ((int) $request->requested_by === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'approval' => 'You cannot reject a purchase request that you created.',
                ]);
            }

            $request->update([
                'status' => PurchaseRequest::STATUS_REJECTED,
                'rejected_by' => $actor->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);

            AuditEvent::record(
                'procurement.purchase_request.rejected',
                $request,
                [
                    'request_number' => $request->request_number,
                    'rejection_reason' => $reason,
                ],
                causer: $actor,
            );

            return $request->fresh(['requester', 'rejector', 'items.measurementUnit', 'items.inventoryItem']);
        });
    }

    public function cancel(PurchaseRequest $purchaseRequest, User $actor): PurchaseRequest
    {
        return DB::transaction(function () use ($purchaseRequest, $actor): PurchaseRequest {
            $request = PurchaseRequest::query()
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);

            $this->ensureOwner($request, $actor);

            if (! in_array($request->status, [
                PurchaseRequest::STATUS_DRAFT,
                PurchaseRequest::STATUS_PENDING_APPROVAL,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or pending purchase requests can be cancelled.',
                ]);
            }

            $request->update([
                'status' => PurchaseRequest::STATUS_CANCELLED,
            ]);

            AuditEvent::record(
                'procurement.purchase_request.cancelled',
                $request,
                ['request_number' => $request->request_number],
                causer: $actor,
            );

            return $request->fresh(['requester', 'items.measurementUnit', 'items.inventoryItem']);
        });
    }

    private function validateData(array $data): array
    {
        $validated = Validator::make($data, [
            'request_date' => ['required', 'date'],
            'required_by' => ['nullable', 'date', 'after_or_equal:request_date'],
            'purpose' => ['required', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:5000'],

            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'items.*.item_name' => ['required_without:items.*.inventory_item_id', 'nullable', 'string', 'max:180'],
            'items.*.measurement_unit_id' => ['required', 'integer', 'exists:measurement_units,id'],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:99999999999.999',
            ],
            'items.*.estimated_unit_cost' => [
                'nullable',
                'numeric',
                'gte:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return $validated;
    }

    private function replaceItems(PurchaseRequest $request, array $items): void
    {
        $request->items()->delete();

        foreach ($items as $index => $data) {
            $unit = MeasurementUnit::query()
                ->whereKey($data['measurement_unit_id'])
                ->where('is_active', true)
                ->first();

            if (! $unit) {
                throw ValidationException::withMessages([
                    "items.{$index}.measurement_unit_id" => 'Select an active measurement unit.',
                ]);
            }

            $inventoryItem = null;

            if (! empty($data['inventory_item_id'])) {
                $inventoryItem = InventoryItem::query()
                    ->whereKey($data['inventory_item_id'])
                    ->where('is_active', true)
                    ->first();

                if (! $inventoryItem) {
                    throw ValidationException::withMessages([
                        "items.{$index}.inventory_item_id" => 'Select an active inventory item.',
                    ]);
                }

                if ((int) $inventoryItem->measurement_unit_id !== (int) $unit->id) {
                    throw ValidationException::withMessages([
                        "items.{$index}.measurement_unit_id" => 'The selected unit does not match the inventory item unit.',
                    ]);
                }
            }

            $request->items()->create([
                'inventory_item_id' => $inventoryItem?->id,
                'item_name' => $inventoryItem?->name ?? trim($data['item_name']),
                'measurement_unit_id' => $unit->id,
                'unit_name' => $unit->symbol,
                'quantity' => $data['quantity'],
                'estimated_unit_cost' => $data['estimated_unit_cost'] ?? 0,
                'notes' => $data['notes'] ?? null,
            ]);
        }
    }

    private function ensureOwner(PurchaseRequest $request, User $actor): void
    {
        if ((int) $request->requested_by !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'purchase_request' => 'Only the user who created this request can perform this action.',
            ]);
        }
    }
}

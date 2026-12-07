<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\InventoryItem;
use App\Models\Section;
use App\Models\Store;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DistributionService
{
    public const RECIPIENT_TEACHER = 'teacher';
    public const RECIPIENT_ADMIN = 'admin_staff';
    public const RECIPIENT_CLASSROOM = 'classroom';
    public const RECIPIENT_STUDENT = 'student';
    public const RECIPIENT_DEPARTMENT = 'department';
    public const RECIPIENT_OTHER = 'other';

    private const RECIPIENT_TYPES = [
        self::RECIPIENT_TEACHER,
        self::RECIPIENT_ADMIN,
        self::RECIPIENT_CLASSROOM,
        self::RECIPIENT_STUDENT,
        self::RECIPIENT_DEPARTMENT,
        self::RECIPIENT_OTHER,
    ];

    public function __construct(
        private readonly CodeGenerator $codeGenerator,
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function createDraft(User $actor, array $data): Distribution
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): Distribution {
            $store = Store::query()
                ->whereKey($validated['store_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $store) {
                throw ValidationException::withMessages([
                    'store_id' => 'Please select an active store.',
                ]);
            }

            $recipient = $this->resolveRecipient($validated);

            $distribution = Distribution::query()->create([
                'distribution_number' => $this->codeGenerator->generate(
                    new Distribution,
                    'distribution_number',
                    'DST',
                ),
                'recipient_type' => $validated['recipient_type'],
                'recipient_user_id' => $recipient['user_id'],
                'recipient_student_id' => $recipient['student_id'],
                'recipient_section_id' => $recipient['section_id'],
                'recipient_name' => $recipient['name'],
                'recipient_reference' => $validated['recipient_reference'] ?? null,
                'department_name' => $recipient['department_name'],
                'recipient_details' => $validated['recipient_details'] ?? null,
                'store_id' => $store->id,
                'purpose' => $validated['purpose'],
                'notes' => $validated['notes'] ?? null,
                'status' => 'draft',
                'created_by' => $actor->id,
            ]);

            foreach ($validated['items'] as $line) {
                $item = InventoryItem::query()
                    ->with('measurementUnit')
                    ->whereKey($line['inventory_item_id'])
                    ->where('is_active', true)
                    ->where('item_type', 'consumable')
                    ->first();

                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more selected items are inactive or are not consumable stock items.',
                    ]);
                }

                $unit = $item->measurementUnit;

                $unitCost = $line['unit_cost'] ?? null;

                DistributionItem::query()->create([
                    'distribution_id' => $distribution->id,
                    'inventory_item_id' => $item->id,
                    'item_name' => $item->name,
                    'item_sku' => $item->sku,
                    'unit_name' => $unit
                        ? trim($unit->name.' '.$unit->symbol)
                        : 'Unit',
                    'quantity' => $line['quantity'],
                    'unit_cost' => $unitCost === '' ? null : $unitCost,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            AuditEvent::record(
                'distribution.created',
                $distribution,
                [
                    'distribution_number' => $distribution->distribution_number,
                    'recipient_type' => $distribution->recipient_type,
                    'recipient_name' => $distribution->recipient_name,
                    'store_id' => $store->id,
                    'item_count' => count($validated['items']),
                ],
                causer: $actor,
            );

            return $distribution->load([
                'store',
                'creator',
                'items.inventoryItem',
            ]);
        }, attempts: 5);
    }

    public function issue(Distribution $distribution, User $actor): Distribution
    {
        if ((int) auth()->id() !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'issued_by' => 'The authenticated user must match the issuing user.',
            ]);
        }

        return DB::transaction(function () use ($distribution, $actor): Distribution {
            $record = Distribution::query()
                ->lockForUpdate()
                ->findOrFail($distribution->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft distributions can be issued. This distribution may already have been issued or cancelled.',
                ]);
            }

            $store = Store::query()
                ->whereKey($record->store_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $store) {
                throw ValidationException::withMessages([
                    'store_id' => 'The selected store is inactive or unavailable.',
                ]);
            }

            $items = $record->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'A distribution must contain at least one item.',
                ]);
            }

            // Validate all lines before applying any stock movement.
            foreach ($items as $line) {
                $item = InventoryItem::query()
                    ->whereKey($line->inventory_item_id)
                    ->where('is_active', true)
                    ->where('item_type', 'consumable')
                    ->lockForUpdate()
                    ->first();

                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => "The item {$line->item_name} is inactive or is not a consumable stock item.",
                    ]);
                }

                if ($this->toMilliunits($line->quantity) <= 0) {
                    throw ValidationException::withMessages([
                        'items' => "The issue quantity for {$line->item_name} must be greater than zero.",
                    ]);
                }
            }

            // StockMovementService performs the balance locking and stock checks.
            foreach ($items as $line) {
                $this->stockMovementService->handle([
                    'inventory_item_id' => $line->inventory_item_id,
                    'movement_type' => StockMovementService::ISSUE,
                    'quantity' => $line->quantity,
                    'unit_cost' => $line->unit_cost,
                    'from_store_id' => $store->id,
                    'reference_type' => 'distribution_item',
                    'reference_id' => $line->id,
                    'notes' => 'Distribution '.$record->distribution_number,
                ]);
            }

            $record->update([
                'status' => 'issued',
                'issued_by' => $actor->id,
                'issued_at' => now(),
            ]);

            AuditEvent::record(
                'distribution.issued',
                $record,
                [
                    'distribution_number' => $record->distribution_number,
                    'recipient_name' => $record->recipient_name,
                    'store_id' => $store->id,
                    'item_count' => $items->count(),
                ],
                causer: $actor,
            );

            return $record->fresh([
                'store',
                'creator',
                'issuer',
                'items.inventoryItem',
            ]);
        }, attempts: 5);
    }

    public function cancelDraft(Distribution $distribution, User $actor): Distribution
    {
        return DB::transaction(function () use ($distribution, $actor): Distribution {
            $record = Distribution::query()
                ->lockForUpdate()
                ->findOrFail($distribution->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft distributions can be cancelled. Issued distributions cannot be cancelled.',
                ]);
            }

            $record->update(['status' => 'cancelled']);

            AuditEvent::record(
                'distribution.cancelled',
                $record,
                [
                    'distribution_number' => $record->distribution_number,
                ],
                causer: $actor,
            );

            return $record->fresh(['store', 'creator', 'items']);
        }, attempts: 5);
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'recipient_type' => [
                'required',
                'string',
                Rule::in(self::RECIPIENT_TYPES),
            ],
            'recipient_user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                'required_if:recipient_type,teacher,admin_staff',
            ],
            'recipient_student_id' => [
                'nullable',
                'integer',
                'exists:students,id',
                'required_if:recipient_type,student',
            ],
            'recipient_section_id' => [
                'nullable',
                'integer',
                'exists:sections,id',
                'required_if:recipient_type,classroom',
            ],
            'recipient_name' => [
                'nullable',
                'string',
                'max:200',
                'required_if:recipient_type,other',
            ],
            'recipient_reference' => ['nullable', 'string', 'max:100'],
            'department_name' => [
                'nullable',
                'string',
                'max:150',
                'required_if:recipient_type,department',
            ],
            'recipient_details' => ['nullable', 'string', 'max:5000'],
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'purpose' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:inventory_items,id',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:99999999999.999',
            ],
            'items.*.unit_cost' => [
                'nullable',
                'numeric',
                'gte:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();
    }

    private function resolveRecipient(array $data): array
    {
        $result = [
            'user_id' => null,
            'student_id' => null,
            'section_id' => null,
            'name' => null,
            'department_name' => null,
        ];

        switch ($data['recipient_type']) {
            case self::RECIPIENT_TEACHER:
                $user = User::query()
                    ->whereKey($data['recipient_user_id'])
                    ->whereHas('teacherProfile', fn ($query) => $query->where('employment_status', 'active'))
                    ->first();

                if (! $user) {
                    throw ValidationException::withMessages([
                        'recipient_user_id' => 'Please select a valid teacher account.',
                    ]);
                }

                $result['user_id'] = $user->id;
                $result['name'] = $user->name;
                break;

            case self::RECIPIENT_ADMIN:
                $user = User::query()->find($data['recipient_user_id']);

                if (! $user || ! $user->hasAnyRole(['ADMIN', 'super_admin'])) {
                    throw ValidationException::withMessages([
                        'recipient_user_id' => 'Please select an administrative staff account.',
                    ]);
                }

                $result['user_id'] = $user->id;
                $result['name'] = $user->name;
                break;

            case self::RECIPIENT_STUDENT:
                $student = Student::query()
                    ->whereKey($data['recipient_student_id'])
                    ->where('status', 'active')
                    ->first();

                if (! $student) {
                    throw ValidationException::withMessages([
                        'recipient_student_id' => 'Please select a valid student.',
                    ]);
                }

                $result['student_id'] = $student->id;
                $result['name'] = $student->full_name;
                $result['user_id'] = null;
                break;

            case self::RECIPIENT_CLASSROOM:
                $section = Section::query()
                    ->whereKey($data['recipient_section_id'])
                    ->where('is_active', true)
                    ->first();

                if (! $section) {
                    throw ValidationException::withMessages([
                        'recipient_section_id' => 'Please select a valid classroom or section.',
                    ]);
                }

                $result['section_id'] = $section->id;
                $result['name'] = $section->name;
                break;

            case self::RECIPIENT_DEPARTMENT:
                $result['name'] = $data['department_name'];
                $result['department_name'] = $data['department_name'];
                break;

            case self::RECIPIENT_OTHER:
                $result['name'] = $data['recipient_name'];
                break;
        }

        return $result;
    }

    private function toMilliunits(string|int|float $quantity): int
    {
        return (int) round(((float) $quantity) * 1000);
    }
}

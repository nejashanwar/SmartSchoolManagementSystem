<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\CostCenter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CostCenterService
{
    public function create(User $actor, array $data): CostCenter
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): CostCenter {
            $parent = $this->validateParent($validated['parent_id'] ?? null);

            $center = CostCenter::query()->create([
                'code' => app(CodeGenerator::class)->generate(
                    new CostCenter(),
                    'code',
                    'CC',
                    padding: 4,
                ),
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'parent_id' => $parent?->id,
                'is_active' => $validated['is_active'] ?? true,
                'created_by' => $actor->id,
            ]);

            AuditEvent::record(
                'finance.cost_center.created',
                $center,
                [
                    'code' => $center->code,
                    'name' => $center->name,
                    'parent_id' => $center->parent_id,
                ],
                causer: $actor,
            );

            return $center->fresh(['parent', 'creator']);
        }, attempts: 5);
    }

    public function update(
        CostCenter $costCenter,
        User $actor,
        array $data,
    ): CostCenter {
        $validated = $this->validateData($data);

        return DB::transaction(function () use (
            $costCenter,
            $actor,
            $validated,
        ): CostCenter {
            $center = CostCenter::query()
                ->lockForUpdate()
                ->findOrFail($costCenter->id);

            $parent = $this->validateParent(
                $validated['parent_id'] ?? null,
                $center,
            );

            $center->update([
                // Cost center codes are permanent identifiers.
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'parent_id' => $parent?->id,
                'is_active' => $validated['is_active'] ?? $center->is_active,
            ]);

            AuditEvent::record(
                'finance.cost_center.updated',
                $center,
                [
                    'code' => $center->code,
                    'name' => $center->name,
                    'parent_id' => $center->parent_id,
                    'is_active' => $center->is_active,
                ],
                causer: $actor,
            );

            return $center->fresh(['parent', 'creator']);
        }, attempts: 5);
    }

    public function deactivate(CostCenter $costCenter, User $actor): CostCenter
    {
        return DB::transaction(function () use ($costCenter, $actor): CostCenter {
            $center = CostCenter::query()
                ->lockForUpdate()
                ->findOrFail($costCenter->id);

            if (! $center->is_active) {
                return $center;
            }

            $center->update(['is_active' => false]);

            AuditEvent::record(
                'finance.cost_center.deactivated',
                $center,
                ['code' => $center->code, 'name' => $center->name],
                causer: $actor,
            );

            return $center->fresh();
        });
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', 'exists:cost_centers,id'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();
    }

    private function validateParent(
        ?int $parentId,
        ?CostCenter $current = null,
    ): ?CostCenter {
        if (! $parentId) {
            return null;
        }

        $parent = CostCenter::query()
            ->lockForUpdate()
            ->findOrFail($parentId);

        if (! $parent->is_active) {
            throw ValidationException::withMessages([
                'parent_id' => 'An inactive cost center cannot be selected as a parent.',
            ]);
        }

        if ($current && (int) $current->id === (int) $parent->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'A cost center cannot be its own parent.',
            ]);
        }

        if ($current) {
            $descendantIds = $this->descendantIds($current);

            if (in_array((int) $parent->id, $descendantIds, true)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A cost center cannot be moved under one of its descendants.',
                ]);
            }
        }

        return $parent;
    }

    private function descendantIds(CostCenter $center): array
    {
        $ids = [];
        $queue = [$center->id];

        while ($queue !== []) {
            $parentId = array_shift($queue);

            $children = CostCenter::query()
                ->where('parent_id', $parentId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($children as $childId) {
                if (! in_array($childId, $ids, true)) {
                    $ids[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return $ids;
    }
}

<?php

namespace App\Services;

use App\Models\InventoryCategory;
use Illuminate\Validation\ValidationException;

class ValidateInventoryCategoryParent
{
    public function validate(?int $parentId, ?InventoryCategory $category = null): void
    {
        if ($parentId === null) {
            return;
        }

        $categories = InventoryCategory::query()
            ->get(['id', 'parent_id', 'is_active'])
            ->keyBy('id');

        $parent = $categories->get($parentId);

        if (! $parent) {
            throw ValidationException::withMessages([
                'data.parent_id' => 'The selected parent category does not exist.',
            ]);
        }

        $isExistingParent = $category
            && (int) $category->parent_id === $parentId;

        if (! $parent->is_active && ! $isExistingParent) {
            throw ValidationException::withMessages([
                'data.parent_id' => 'You can only select an active parent category.',
            ]);
        }

        $currentId = $category ? (int) $category->getKey() : null;
        $visited = [];
        $ancestorId = $parentId;

        while ($ancestorId !== null) {
            if ($currentId !== null && $ancestorId === $currentId) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'A category cannot be its own parent or a descendant of itself.',
                ]);
            }

            if (isset($visited[$ancestorId])) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'The selected parent belongs to an invalid category hierarchy.',
                ]);
            }

            $visited[$ancestorId] = true;
            $ancestor = $categories->get($ancestorId);

            if (! $ancestor) {
                break;
            }

            $ancestorId = $ancestor->parent_id === null
                ? null
                : (int) $ancestor->parent_id;
        }
    }
}

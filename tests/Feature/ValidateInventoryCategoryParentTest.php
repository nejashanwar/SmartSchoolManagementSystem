<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Services\ValidateInventoryCategoryParent;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ValidateInventoryCategoryParentTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function category(string $code, ?int $parentId = null, bool $active = true): InventoryCategory
    {
        return InventoryCategory::query()->create([
            'code' => $code,
            'name' => str_replace('-', ' ', $code),
            'parent_id' => $parentId,
            'is_active' => $active,
        ]);
    }

    public function test_accepts_a_valid_active_parent(): void
    {
        $parent = $this->category('PARENT-001');

        app(ValidateInventoryCategoryParent::class)->validate($parent->id);

        $this->assertDatabaseHas('inventory_categories', [
            'id' => $parent->id,
            'is_active' => true,
        ]);
    }

    public function test_accepts_a_category_without_a_parent(): void
    {
        app(ValidateInventoryCategoryParent::class)->validate(null);

        $this->assertDatabaseCount('inventory_categories', 0);
    }

    public function test_rejects_a_nonexistent_parent(): void
    {
        try {
            app(ValidateInventoryCategoryParent::class)->validate(999999);

            $this->fail('A nonexistent parent must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.parent_id', $exception->errors());
        }
    }

    public function test_rejects_a_new_inactive_parent(): void
    {
        $parent = $this->category('INACTIVE-001', active: false);

        try {
            app(ValidateInventoryCategoryParent::class)->validate($parent->id);

            $this->fail('An inactive parent must not be selected for a new category.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.parent_id', $exception->errors());
        }
    }

    public function test_allows_an_existing_inactive_parent_to_remain_unchanged(): void
    {
        $parent = $this->category('INACTIVE-002', active: false);
        $child = $this->category('CHILD-001', $parent->id);

        app(ValidateInventoryCategoryParent::class)->validate(
            $parent->id,
            $child
        );

        $this->assertSame($parent->id, $child->fresh()->parent_id);
    }

    public function test_rejects_a_category_as_its_own_parent(): void
    {
        $category = $this->category('SELF-001');

        try {
            app(ValidateInventoryCategoryParent::class)->validate(
                $category->id,
                $category
            );

            $this->fail('A category cannot be its own parent.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.parent_id', $exception->errors());
        }
    }

    public function test_rejects_a_descendant_as_parent(): void
    {
        $root = $this->category('ROOT-001');
        $child = $this->category('CHILD-002', $root->id);
        $grandchild = $this->category('GRANDCHILD-001', $child->id);

        try {
            app(ValidateInventoryCategoryParent::class)->validate(
                $grandchild->id,
                $root
            );

            $this->fail('A descendant cannot become its ancestor parent.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.parent_id', $exception->errors());
        }
    }
}

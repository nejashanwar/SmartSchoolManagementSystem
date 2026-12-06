<?php

namespace App\Filament\Resources\InventoryCategories\Schemas;

use App\Models\InventoryCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InventoryCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('name')
                ->label('Category Name')
                ->required()
                ->maxLength(150),

            Select::make('parent_id')
                ->label('Parent Category')
                ->options(fn ($record): array => self::parentCategoryOptions($record))
                ->searchable()
                ->nullable()
                ->placeholder('No parent (top-level category)')
                ->helperText('Choose a parent category, or leave empty for a top-level category.'),

            Textarea::make('description')
                ->label('Description')
                ->rows(3)
                ->columnSpanFull(),

            Toggle::make('is_active')
                ->label('Active')
                ->default(true),
        ]);
    }

    /**
     * Return all descendants of the given category.
     *
     * @return array<int>
     */
    private static function descendantIds(InventoryCategory $category): array
    {
        $ids = [];
        $frontier = [$category->getKey()];

        while ($frontier !== []) {
            $children = InventoryCategory::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $newIds = array_values(array_diff($children, $ids));

            if ($newIds === []) {
                break;
            }

            $ids = array_merge($ids, $newIds);
            $frontier = $newIds;
        }

        return $ids;
    }

    /**
     * Build parent options in hierarchical order with visible indentation.
     *
     * @return array<int, string>
     */
    private static function parentCategoryOptions(?InventoryCategory $record): array
    {
        $categories = InventoryCategory::query()
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id', 'is_active']);

        $excludedIds = [];

        if ($record) {
            $excludedIds = self::descendantIds($record);
            $excludedIds[] = (int) $record->getKey();
        }

        $childrenByParent = $categories->groupBy(
            fn (InventoryCategory $category): int => (int) ($category->parent_id ?? 0)
        );

        $options = [];
        $visited = [];

        $walk = function ($parentId, int $depth) use (
            &$walk,
            &$options,
            &$visited,
            $childrenByParent,
            $excludedIds,
            $record
        ): void {
            foreach ($childrenByParent->get((int) ($parentId ?? 0), collect()) as $category) {
                $id = (int) $category->getKey();

                if (isset($visited[$id])) {
                    continue;
                }

                $visited[$id] = true;

                $isCurrentParent = $record
                    && (int) $record->parent_id === $id;

                if (! in_array($id, $excludedIds, true)
                    && ($category->is_active || $isCurrentParent)) {
                    $indent = str_repeat('— ', $depth);
                    $inactiveLabel = $category->is_active ? '' : ' (Inactive - current)';

                    $options[$id] = $indent . $category->name . $inactiveLabel;
                }

                $walk($id, $depth + 1);
            }
        };

        $walk(null, 0);

        // Include any remaining categories safely, without looping on malformed data.
        foreach ($categories as $category) {
            $id = (int) $category->getKey();

            if (! isset($visited[$id])) {
                $walk($category->parent_id, 0);
            }
        }

        return $options;
    }

}

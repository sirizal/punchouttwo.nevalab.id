<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Collection;

class CategoryHierarchy
{
    /**
     * Build category options labeled with their full hierarchy.
     *
     * @return array<int, string>
     */
    public static function options(bool $leavesOnly = false): array
    {
        $categories = Category::query()
            ->select(['id', 'name', 'parent_id'])
            ->get()
            ->keyBy('id');

        $displayable = $categories->sortBy('name');

        if ($leavesOnly) {
            $parentIds = $categories->pluck('parent_id')->filter()->all();

            $displayable = $displayable->reject(
                fn (Category $category): bool => in_array($category->getKey(), $parentIds, true),
            );
        }

        return $displayable
            ->mapWithKeys(fn (Category $category): array => [
                $category->getKey() => self::path($category, $categories),
            ])
            ->all();
    }

    /**
     * Get a category's full hierarchy label, e.g. "Root / Group / Leaf".
     */
    public static function label(int $categoryId): ?string
    {
        $categories = Category::query()
            ->select(['id', 'name', 'parent_id'])
            ->get()
            ->keyBy('id');

        $category = $categories->get($categoryId);

        return $category instanceof Category ? self::path($category, $categories) : null;
    }

    /**
     * @param  Collection<array-key, Category>  $categories
     */
    private static function path(Category $category, Collection $categories): string
    {
        $names = [];
        $visited = [];
        $node = $category;

        while ($node !== null && ! in_array($node->getKey(), $visited, true)) {
            $visited[] = $node->getKey();
            array_unshift($names, $node->name);
            $node = $node->parent_id ? $categories->get($node->parent_id) : null;
        }

        return implode(' / ', $names);
    }
}

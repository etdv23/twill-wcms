<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Services;

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PostCategoryTreeManager
{
    public const MAX_LEVELS = 3;

    /**
     * @return Collection<int, PostCategory>
     */
    public function lockTree(): Collection
    {
        return PostCategory::withTrashed()->orderBy('id')->lockForUpdate()->get();
    }

    public function validateParent(mixed $value, ?PostCategory $category): ?int
    {
        if (in_array($value, [null, '', 0, '0'], true)) {
            return null;
        }

        $parentId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $parent = $parentId === false ? null : PostCategory::query()->find($parentId);

        if ($parent === null) {
            throw ValidationException::withMessages(['parent_id' => 'Select an existing category as the parent.']);
        }

        if ($category !== null && ($parent->is($category) || $parent->isDescendantOf($category))) {
            throw ValidationException::withMessages(['parent_id' => 'A category cannot be moved under itself or its descendants.']);
        }

        $level = $parent->ancestors()->count() + 2;
        $this->validateLevel($level, 'parent_id');

        if ($category !== null) {
            $deepest = $category->descendants()->withDepth()->orderByDesc('depth')->first();
            if ($deepest !== null) {
                $this->validateLevel($level + $deepest->depth - $category->ancestors()->count(), 'parent_id');
            }
        }

        return $parentId;
    }

    public function reorder(array $tree): void
    {
        $ids = [];
        $tree = $this->normalize($tree, $ids);
        sort($ids);

        DB::transaction(function () use ($tree, $ids): void {
            $current = $this->lockTree()->reject->trashed()->modelKeys();
            if ($ids !== $current) {
                throw ValidationException::withMessages(['ids' => 'The reorder must include each active category exactly once.']);
            }

            PostCategory::query()->rebuildTree($tree);
        }, 3);
    }

    private function normalize(array $tree, array &$ids, int $level = 1): array
    {
        $ordered = [];
        foreach (array_values($tree) as $position => $node) {
            $this->validateLevel($level, 'ids');
            $id = filter_var($node['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $children = $node['children'] ?? [];
            if (! is_array($node) || $id === false || ! is_array($children)) {
                throw ValidationException::withMessages(['ids' => 'Each category requires an ID and a list of children.']);
            }

            $ids[] = $id;
            $ordered[] = ['id' => $id, 'position' => $position + 1, 'children' => $this->normalize($children, $ids, $level + 1)];
        }

        return $ordered;
    }

    private function validateLevel(int $level, string $field): void
    {
        if ($level > self::MAX_LEVELS) {
            throw ValidationException::withMessages([$field => 'Categories cannot be nested more than three levels deep.']);
        }
    }
}

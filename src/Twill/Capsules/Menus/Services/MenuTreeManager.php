<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Services;

use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MenuTreeManager
{
    public const MAX_DEPTH = 4;

    public function assertParentAllowed(MenuItem $item, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = MenuItem::query()->find($parentId);

        if ($parent === null || (int) $parent->menu_id !== (int) $item->menu_id) {
            throw ValidationException::withMessages([
                'parent_id' => 'The parent item must belong to the same Menu.',
            ]);
        }

        if ($item->exists && ($parent->is($item) || $parent->isDescendantOf($item))) {
            throw ValidationException::withMessages([
                'parent_id' => 'A Menu item cannot be parented to itself or one of its descendants.',
            ]);
        }

        if ($parent->ancestors()->count() + 2 + $this->subtreeHeight($item) > self::MAX_DEPTH) {
            throw ValidationException::withMessages([
                'parent_id' => 'Menu items may not be nested deeper than four levels.',
            ]);
        }
    }

    /**
     * Number of levels below the item, so a move accounts for its whole subtree.
     */
    private function subtreeHeight(MenuItem $item): int
    {
        if (! $item->exists) {
            return 0;
        }

        $deepest = MenuItem::scoped(['menu_id' => $item->menu_id])
            ->withDepth()
            ->whereDescendantOf($item)
            ->get()
            ->max('depth');

        return $deepest === null ? 0 : (int) $deepest - $item->ancestors()->count();
    }

    /**
     * @param  array<int, array{id: int, children?: array}>  $tree
     */
    public function reorder(Menu $menu, array $tree): void
    {
        $submittedIds = [];
        $normalizedTree = $this->normalizeTree($tree, $submittedIds);

        if (count($submittedIds) !== count(array_unique($submittedIds))) {
            throw ValidationException::withMessages([
                'items' => 'Each Menu item must appear exactly once.',
            ]);
        }

        sort($submittedIds);

        DB::transaction(function () use ($menu, $normalizedTree, $submittedIds): void {
            // Read ownership under the lock so an item created concurrently cannot be silently re-rooted.
            $ownedIds = $menu->menuItems()
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            if ($submittedIds !== $ownedIds) {
                throw ValidationException::withMessages([
                    'items' => 'The reordered tree must contain every item from this Menu and no others.',
                ]);
            }

            MenuItem::scoped(['menu_id' => $menu->getKey()])
                ->rebuildTree($normalizedTree);
        }, 3);
    }

    /**
     * @param  array<int, array{id: int, children?: array}>  $tree
     * @param  array<int, int>  $submittedIds
     * @return array<int, array{id: int, position: int, children: array}>
     */
    private function normalizeTree(array $tree, array &$submittedIds, int $depth = 1): array
    {
        if ($depth > self::MAX_DEPTH) {
            throw ValidationException::withMessages([
                'items' => 'Menu items may not be nested deeper than four levels.',
            ]);
        }

        $normalized = [];

        foreach (array_values($tree) as $position => $node) {
            if (! is_array($node) || ! isset($node['id']) || ! is_numeric($node['id'])) {
                throw ValidationException::withMessages([
                    'items' => 'Every reordered Menu item must have a numeric ID.',
                ]);
            }

            $id = (int) $node['id'];
            $children = $node['children'] ?? [];

            if (! is_array($children)) {
                throw ValidationException::withMessages([
                    'items' => 'Menu item children must be an array.',
                ]);
            }

            $submittedIds[] = $id;
            $normalized[] = [
                'id' => $id,
                'position' => $position + 1,
                'children' => $children === []
                    ? []
                    : $this->normalizeTree($children, $submittedIds, $depth + 1),
            ];
        }

        return $normalized;
    }
}

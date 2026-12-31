<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;

beforeEach(function () {
    $locale = (string) config('app.fallback_locale');
    $items = app(MenuItemRepository::class);
    $this->items = $items;
    $this->menu = app(MenuRepository::class)->create([
        'slug' => 'subtree',
        'title' => [$locale => 'Subtree test'],
        'languages' => [['value' => $locale, 'published' => true]],
    ]);
    $menu = $this->menu;

    $createItem = static function (string $label, ?int $parentId = null) use ($locale, $items, $menu): MenuItem {
        /** @var MenuItem $item */
        $item = $items->create([
            'menu_id' => $menu->getKey(),
            'parent_id' => $parentId,
            'destination_type' => 'none',
            'label' => [$locale => $label],
            'languages' => [['value' => $locale, 'published' => true]],
        ]);

        return $item;
    };

    $root = $createItem('Root');
    $this->child = $createItem('Child', $root->getKey());
    $this->grandchild = $createItem('Grandchild', $this->child->getKey());
    $this->sibling = $createItem('Sibling', $root->getKey());
    $this->itemIds = [$root->getKey(), $this->child->getKey(), $this->grandchild->getKey(), $this->sibling->getKey()];
    $this->subtreeIds = [$this->child->getKey(), $this->grandchild->getKey()];
});

it('deletes exactly the complete subtree of a MenuItem', function () {
    expect($this->items->delete($this->child->getKey()))->toBeTrue()
        ->and(MenuItem::query()->whereIn('id', $this->subtreeIds)->exists())->toBeFalse()
        ->and(MenuItem::onlyTrashed()->whereIn('id', $this->subtreeIds)->count())->toBe(2)
        ->and(MenuItem::query()->whereKey($this->sibling->getKey())->exists())->toBeTrue();
});

it('restores the complete subtree of a MenuItem', function () {
    $this->items->delete($this->child->getKey());

    expect($this->items->restore($this->child->getKey()))->toBeTrue()
        ->and(MenuItem::query()->whereIn('id', $this->subtreeIds)->count())->toBe(2);
});

it('keeps the item aggregate when a Menu is soft-deleted and restored', function () {
    $this->menu->delete();

    expect(MenuItem::query()->whereIn('id', $this->itemIds)->count())->toBe(4);

    $this->menu->restore();

    expect(MenuItem::query()->whereIn('id', $this->itemIds)->count())->toBe(4);
});

it('cascades permanent Menu deletion to its items', function () {
    $this->menu->delete();
    $this->menu->forceDelete();

    expect(MenuItem::withTrashed()->whereIn('id', $this->itemIds)->exists())->toBeFalse();
});

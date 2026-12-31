<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Services\MenuTreeManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $locale = (string) config('app.fallback_locale');
    $menus = app(MenuRepository::class);
    $items = app(MenuItemRepository::class);
    $this->locale = $locale;
    $this->items = $items;
    $this->trees = app(MenuTreeManager::class);

    $this->menuA = $menus->create([
        'slug' => 'tree-a',
        'title' => [$locale => 'Tree A'],
        'languages' => [['value' => $locale, 'published' => true]],
    ]);
    $this->menuB = $menus->create([
        'slug' => 'tree-b',
        'title' => [$locale => 'Tree B'],
        'languages' => [['value' => $locale, 'published' => true]],
    ]);

    $this->createItem = static function (Menu $menu, string $label, ?int $parentId = null) use ($locale, $items): MenuItem {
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

    $this->a1 = ($this->createItem)($this->menuA, 'A1');
    $this->b1 = ($this->createItem)($this->menuB, 'B1');
    $this->a2 = ($this->createItem)($this->menuA, 'A2');
});

it('translates MenuItems and positions them within their Menu', function () {
    expect($this->a1->position)->toBe(1)
        ->and($this->a2->position)->toBe(2)
        ->and($this->b1->position)->toBe(1)
        ->and($this->a1->translate($this->locale)?->label)->toBe('A1');
});

it('rejects a cross-Menu parent on update without changing ownership', function () {
    expect(fn () => $this->items->update($this->a2->getKey(), ['menu_id' => $this->menuB->getKey(), 'parent_id' => $this->b1->getKey()]))
        ->toThrow(ValidationException::class);

    expect((int) $this->a2->refresh()->menu_id)->toBe((int) $this->menuA->getKey());
});

it('creates a child when parent_id is given before menu_id', function () {
    // Field order must not matter: Nestedset resolves parent_id within the menu_id scope when it is set.
    $nested = $this->items->create([
        'parent_id' => $this->a1->getKey(),
        'menu_id' => $this->menuA->getKey(),
        'destination_type' => 'none',
        'label' => [$this->locale => 'Nested'],
        'languages' => [['value' => $this->locale, 'published' => true]],
    ]);

    expect((int) $nested->parent_id)->toBe((int) $this->a1->getKey());
});

it('rejects a cross-Menu parent on create', function () {
    expect(fn () => ($this->createItem)($this->menuA, 'Cross-menu child', $this->b1->getKey()))
        ->toThrow(ValidationException::class);
});

it('persists a valid Menu tree', function () {
    $this->trees->reorder($this->menuA, [
        [
            'id' => $this->a2->getKey(),
            'children' => [['id' => $this->a1->getKey(), 'children' => []]],
        ],
    ]);

    expect((int) $this->a1->refresh()->parent_id)->toBe((int) $this->a2->getKey())
        ->and($this->a2->refresh()->parent_id)->toBeNull();
});

it('rejects an invalid Menu tree without partially changing the hierarchy', function (string $case) {
    [$a1, $a2, $b1] = [$this->a1->getKey(), $this->a2->getKey(), $this->b1->getKey()];
    $this->trees->reorder($this->menuA, [['id' => $a2, 'children' => [['id' => $a1, 'children' => []]]]]);
    $hierarchy = fn (): array => [
        $this->a1->refresh()->_lft, $this->a1->_rgt, $this->a1->parent_id,
        $this->a2->refresh()->_lft, $this->a2->_rgt, $this->a2->parent_id,
    ];
    $before = $hierarchy();

    $invalidTree = match ($case) {
        'missing item' => [['id' => $a1, 'children' => []]],
        'duplicate item' => [
            ['id' => $a1, 'children' => []],
            ['id' => $a1, 'children' => []],
        ],
        'foreign item' => [
            ['id' => $a1, 'children' => []],
            ['id' => $b1, 'children' => []],
        ],
        'too deep and cyclic' => [[
            'id' => $a2,
            'children' => [[
                'id' => $a1,
                'children' => [[
                    'id' => $a2,
                    'children' => [[
                        'id' => $a1,
                        'children' => [[
                            'id' => $a2,
                            'children' => [],
                        ]],
                    ]],
                ]],
            ]],
        ]],
        default => throw new LogicException("Unknown case [{$case}]."),
    };

    expect(fn () => $this->trees->reorder($this->menuA, $invalidTree))->toThrow(ValidationException::class);

    expect($hierarchy())->toBe($before);
})->with(['missing item', 'duplicate item', 'foreign item', 'too deep and cyclic']);

it('rejects moving an item whose subtree would reach a fifth level', function () {
    $level1 = ($this->createItem)($this->menuA, 'Level 1');
    $level2 = ($this->createItem)($this->menuA, 'Level 2', $level1->getKey());
    $level3 = ($this->createItem)($this->menuA, 'Level 3', $level2->getKey());
    $x = ($this->createItem)($this->menuA, 'X');
    $y = ($this->createItem)($this->menuA, 'Y', $x->getKey());
    $snapshot = fn (): array => MenuItem::query()->where('menu_id', $this->menuA->getKey())
        ->orderBy('id')->get(['id', 'parent_id', '_lft', '_rgt'])->toArray();
    $before = $snapshot();

    expect(fn () => $this->items->update($x->getKey(), ['parent_id' => $level3->getKey()]))
        ->toThrow(ValidationException::class, 'four levels');

    expect($snapshot())->toBe($before)
        ->and($y->refresh()->ancestors()->count())->toBe(1);
});

it('allows moving a subtree that stays within four levels', function () {
    $level1 = ($this->createItem)($this->menuA, 'Level 1');
    $level2 = ($this->createItem)($this->menuA, 'Level 2', $level1->getKey());
    $x = ($this->createItem)($this->menuA, 'X');
    $y = ($this->createItem)($this->menuA, 'Y', $x->getKey());

    $this->items->update($x->getKey(), ['parent_id' => $level2->getKey()]);

    expect((int) $x->refresh()->parent_id)->toBe((int) $level2->getKey())
        ->and($y->refresh()->ancestors()->count())->toBe(3);
});

it('rejects a reorder that misses an item created after it was prepared', function () {
    $prepared = [
        ['id' => $this->a2->getKey(), 'children' => [['id' => $this->a1->getKey(), 'children' => []]]],
    ];
    $late = ($this->createItem)($this->menuA, 'Created meanwhile');
    $parents = fn (): array => MenuItem::query()->where('menu_id', $this->menuA->getKey())->orderBy('id')->pluck('parent_id', 'id')->all();
    $before = $parents();

    expect(fn () => $this->trees->reorder($this->menuA, $prepared))
        ->toThrow(ValidationException::class, 'every item from this Menu');

    expect($parents())->toBe($before)
        ->and($late->refresh()->parent_id)->toBeNull();
});

it('reads Menu item ownership under the reorder lock', function () {
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->trees->reorder($this->menuA, [['id' => $this->a1->getKey()], ['id' => $this->a2->getKey()]]);
    $itemReads = collect(DB::getQueryLog())->pluck('query')
        ->filter(fn (string $query): bool => str_starts_with($query, 'select') && str_contains($query, '`menu_items`'))
        ->values();
    DB::disableQueryLog();

    expect($itemReads->first())->toContain('for update');
});

<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();

    $locale = (string) config('app.fallback_locale');
    $languages = [['value' => $locale, 'published' => true]];
    $menus = app(MenuRepository::class);
    $items = app(MenuItemRepository::class);
    $this->menu = $menus->create(['slug' => 'reorder-a', 'title' => [$locale => 'Reorder A'], 'languages' => $languages]);
    $this->otherMenu = $menus->create(['slug' => 'reorder-b', 'title' => [$locale => 'Reorder B'], 'languages' => $languages]);

    $createItem = static function (Menu $owner, string $label) use ($items, $locale, $languages): MenuItem {
        /** @var MenuItem $item */
        $item = $items->create([
            'menu_id' => $owner->getKey(),
            'parent_id' => null,
            'destination_type' => 'none',
            'label' => [$locale => $label],
            'languages' => $languages,
        ]);

        return $item;
    };

    $this->first = $createItem($this->menu, 'First');
    $this->second = $createItem($this->menu, 'Second');
    $this->third = $createItem($this->menu, 'Third');
    $this->fourth = $createItem($this->menu, 'Fourth');
    $this->fifth = $createItem($this->menu, 'Fifth');
    $this->foreign = $createItem($this->otherMenu, 'Foreign');

    $this->snapshot = fn (): array => MenuItem::withTrashed()
        ->whereIn('menu_id', [$this->menu->getKey(), $this->otherMenu->getKey()])
        ->orderBy('id')
        ->get(['id', 'menu_id', 'parent_id', 'position', '_lft', '_rgt'])
        ->toArray();

    $this->node = static fn (MenuItem $item, array $children = []): array => ['id' => $item->getKey(), 'children' => $children];
});

it('configures the nested MenuItem listing for Menu-scoped four-level reordering', function () {
    $listing = $this->twillRequest('GET', "menus/{$this->menu->getKey()}/menuItems", json: false);

    $listing->assertOk();
    expect(str_replace('\/', '/', (string) $listing->getContent()))
        ->toContain(route('twill.menus.menuItems.reorder', ['menu' => $this->menu->getKey()], false))
        ->toContain('<a17-nested-datatable')
        ->toContain(':draggable="true"')
        ->toContain(':max-depth="3"');
});

it('saves a valid Menu tree through the reorder endpoint', function () {
    $node = $this->node;

    $this->twillRequest('POST', "menus/{$this->menu->getKey()}/menuItems/reorder", ['ids' => [
        $node($this->second, [$node($this->first, [$node($this->third)])]),
        $node($this->fourth),
        $node($this->fifth),
    ]])->assertOk();

    expect($this->first->refresh()->parent_id)->toBe($this->second->getKey())
        ->and($this->third->refresh()->parent_id)->toBe($this->first->getKey())
        ->and($this->second->refresh()->parent_id)->toBeNull()
        ->and($this->second->position)->toBe(1)
        ->and($this->fourth->refresh()->position)->toBe(2);
});

it('rejects an invalid reorder without partially changing persisted trees', function (string $case) {
    $node = $this->node;
    [$first, $second, $third, $fourth, $fifth, $foreign] = [$this->first, $this->second, $this->third, $this->fourth, $this->fifth, $this->foreign];

    [$routeMenu, $tree] = match ($case) {
        'cross-menu request' => [$this->otherMenu, [$node($second), $node($first), $node($third), $node($fourth), $node($fifth)]],
        'foreign item' => [$this->menu, [$node($second), $node($first), $node($third), $node($fourth), $node($fifth), $node($foreign)]],
        'foreign parent' => [$this->menu, [$node($foreign, [$node($second), $node($first), $node($third), $node($fourth), $node($fifth)])]],
        'missing item' => [$this->menu, [$node($second), $node($first), $node($third), $node($fourth)]],
        'duplicate item' => [$this->menu, [$node($second), $node($first), $node($third), $node($fourth), $node($fifth), $node($fifth)]],
        'fifth level' => [$this->menu, [$node($first, [$node($second, [$node($third, [$node($fourth, [$node($fifth)])])])])]],
        'malformed tree' => [$this->menu, 'not-a-tree'],
        default => throw new LogicException("Unknown case [{$case}]."),
    };

    $this->twillRequest('POST', "menus/{$this->menu->getKey()}/menuItems/reorder", ['ids' => [
        $node($second, [$node($first, [$node($third)])]),
        $node($fourth),
        $node($fifth),
    ]])->assertOk();
    $beforeRejected = ($this->snapshot)();

    $this->twillRequest('POST', "menus/{$routeMenu->getKey()}/menuItems/reorder", ['ids' => $tree])->assertStatus(422);

    expect(($this->snapshot)())->toBe($beforeRejected);
})->with([
    'cross-menu request',
    'foreign item',
    'foreign parent',
    'missing item',
    'duplicate item',
    'fifth level',
    'malformed tree',
]);

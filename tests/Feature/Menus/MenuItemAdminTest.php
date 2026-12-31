<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();

    $locale = (string) config('app.fallback_locale');
    $this->locale = $locale;
    $this->languages = [['value' => $locale, 'published' => true]];
    $menus = app(MenuRepository::class);
    $this->menu = $menus->create(['slug' => 'items-a', 'title' => [$locale => 'Items A'], 'languages' => $this->languages]);
    $this->otherMenu = $menus->create(['slug' => 'items-b', 'title' => [$locale => 'Items B'], 'languages' => $this->languages]);
    $this->menuPath = "menus/{$this->menu->getKey()}/menuItems";
    $this->itemsUrl = route('twill.menus.menuItems.index', ['menu' => $this->menu->getKey()], false);
    $this->menuEditUrl = route('twill.menus.edit', ['menu' => $this->menu->getKey()], false);

    $this->html = fn (string $uri): string => str_replace('\/', '/', (string) $this->twillRequest('GET', $uri, json: false)->assertOk()->getContent());

    $this->storeHome = function (): MenuItem {
        $this->twillRequest('POST', $this->menuPath, [
            'label' => [$this->locale => 'Home'],
            'destination_type' => 'url',
            'url' => [$this->locale => '/'],
            'languages' => $this->languages,
        ])->assertOk();

        return MenuItem::query()->where('menu_id', $this->menu->getKey())->firstOrFail();
    };

    // Mirrors twill/frontend/js/utils/getFormData.js, which always submits these keys and uses parent_id 0 for roots.
    $this->twillFormPayload = static fn (array $fields, int $parentId = 0): array => $fields + [
        'cmsSaveType' => 'update',
        'published' => false,
        'public' => false,
        'publish_start_date' => null,
        'publish_end_date' => null,
        'parent_id' => $parentId,
        'medias' => [],
        'browsers' => [],
        'blocks' => [],
        'repeaters' => [],
        'languages' => [['shortlabel' => strtoupper($locale), 'label' => $locale, 'value' => $locale, 'published' => true]],
    ];
});

it('scopes the MenuItem routes to their parent Menu', function (string $routeName, string $uri) {
    expect(app('router')->getRoutes()->getByName($routeName)?->uri())->toBe($uri);
})->with([
    ['twill.menus.menuItems.index', 'admin/menus/{menu}/menuItems'],
    ['twill.menus.menuItems.create', 'admin/menus/{menu}/menuItems/create'],
    ['twill.menus.menuItems.store', 'admin/menus/{menu}/menuItems'],
    ['twill.menus.menuItems.edit', 'admin/menus/{menu}/menuItems/{menuItem}/edit'],
    ['twill.menus.menuItems.update', 'admin/menus/{menu}/menuItems/{menuItem}'],
]);

it('renders the MenuItem listing with full-page creation and Menu breadcrumbs', function () {
    expect(($this->html)($this->menuPath))
        ->toContain(route('twill.menus.menuItems.create', ['menu' => $this->menu->getKey()], false))
        ->toContain($this->menuEditUrl);
});

it('renders the full-page create form with Menu context and without menu_id', function () {
    expect(($this->html)("{$this->menuPath}/create"))
        ->toContain($this->itemsUrl)
        ->toContain($this->menuEditUrl)
        ->not->toContain('menu_id');
});

it('rejects a submitted menu_id on create', function () {
    $this->twillRequest('POST', $this->menuPath, [
        'menu_id' => $this->otherMenu->getKey(),
        'label' => [$this->locale => 'Forged'],
        'destination_type' => 'none',
        'languages' => $this->languages,
    ])->assertStatus(422);

    expect(MenuItem::query()->whereIn('menu_id', [$this->menu->getKey(), $this->otherMenu->getKey()])->exists())->toBeFalse();
});

it('assigns the route Menu on create and redirects within it', function () {
    $store = $this->twillRequest('POST', $this->menuPath, [
        'label' => [$this->locale => 'Home'],
        'destination_type' => 'url',
        'url' => [$this->locale => '/'],
        'languages' => $this->languages,
    ]);
    $item = MenuItem::query()->where('menu_id', $this->menu->getKey())->first();

    $store->assertOk();
    expect($item)->not->toBeNull()
        ->and($store->json('redirect'))->toBe(url(route('twill.menus.menuItems.edit', ['menu' => $this->menu->getKey(), 'menuItem' => $item->getKey()], false)));
});

it('renders the full-page edit form with Menu context and without menu_id', function () {
    $item = ($this->storeHome)();

    expect(($this->html)("{$this->menuPath}/{$item->getKey()}/edit"))
        ->toContain($this->itemsUrl)
        ->toContain($this->menuEditUrl)
        ->not->toContain('menu_id');
});

it('creates a root item and updates a nested item with the Twill form payload', function () {
    $item = ($this->storeHome)();

    $adminCreate = $this->twillRequest('POST', $this->menuPath, ($this->twillFormPayload)([
        'label' => [$this->locale => 'Created from admin'],
        'destination_type' => 'none',
        'open_in_new_tab' => false,
        'icon_key' => null,
    ]));
    $adminItem = MenuItem::query()->where('menu_id', $this->menu->getKey())->whereKeyNot($item->getKey())->first();

    $adminCreate->assertOk();
    expect($adminItem)->not->toBeNull()
        ->and($adminItem->parent_id)->toBeNull();

    $adminItem->appendToNode($item)->save();
    $adminUpdate = $this->twillRequest('PUT', "{$this->menuPath}/{$adminItem->getKey()}", ($this->twillFormPayload)([
        'label' => [$this->locale => 'Edited nested item'],
        'destination_type' => 'none',
        'open_in_new_tab' => false,
        'icon_key' => null,
    ], (int) $item->getKey()));
    $adminItem->refresh();

    $adminUpdate->assertOk();
    expect((int) $adminItem->parent_id)->toBe((int) $item->getKey())
        ->and($adminItem->translate($this->locale)?->label)->toBe('Edited nested item');
});

it('offers a Cancel link back to the item tree only in the create title modal', function () {
    $item = ($this->storeHome)();
    $createHtml = ($this->html)("{$this->menuPath}/create");
    $editHtml = ($this->html)("{$this->menuPath}/{$item->getKey()}/edit");
    $createModal = substr($createHtml, (int) strpos($createHtml, 'slot="modal-form"'), 2000);
    $editModal = substr($editHtml, (int) strpos($editHtml, 'slot="modal-form"'), 2000);

    expect($createModal)
        ->toContain('href="'.url($this->itemsUrl).'"')
        ->toContain('>Cancel</a17-button>')
        ->and($createHtml)->toContain('.titleEditor form > .wcms-menu-item-create-cancel')
        ->and($editModal)->not->toContain('>Cancel</a17-button>');
});

it('seeds translated create fields with a locale map instead of null', function (string $translatedField) {
    expect(($this->html)("{$this->menuPath}/create"))
        ->not->toMatch("/name: '$translatedField',\s*value: null/");
})->with(['label', 'url']);

it('offers submit options without publication wording that default to the item tree', function () {
    $item = ($this->storeHome)();

    expect(($this->html)("{$this->menuPath}/create"))
        ->toContain('"update":[{"name":"create-close","text":"Create and return to items"}')
        ->and(($this->html)("{$this->menuPath}/{$item->getKey()}/edit"))
        ->toContain('"update":[{"name":"update","text":"Update"}');
});

it('redirects create actions within the Menu', function (string $saveType, string $routeName) {
    $response = $this->twillRequest('POST', $this->menuPath, ($this->twillFormPayload)([
        'cmsSaveType' => $saveType,
        'label' => [$this->locale => "Saved with $saveType"],
        'destination_type' => 'none',
    ]));

    expect($response->json('redirect'))->toBe(url(route($routeName, ['menu' => $this->menu->getKey()], false)));
})->with([
    ['create-close', 'twill.menus.menuItems.index'],
    ['create-new', 'twill.menus.menuItems.create'],
]);

it('returns to the item tree after updating and closing a nested item', function () {
    $item = ($this->storeHome)();
    $this->twillRequest('POST', $this->menuPath, ($this->twillFormPayload)([
        'label' => [$this->locale => 'Nested'],
        'destination_type' => 'none',
    ]))->assertOk();
    $nested = MenuItem::query()->where('menu_id', $this->menu->getKey())->whereKeyNot($item->getKey())->firstOrFail();
    $nested->appendToNode($item)->save();

    $updateClose = $this->twillRequest('PUT', "{$this->menuPath}/{$nested->getKey()}", ($this->twillFormPayload)([
        'cmsSaveType' => 'update-close',
        'label' => [$this->locale => 'Edited nested item'],
        'destination_type' => 'none',
    ], (int) $item->getKey()));

    expect((string) ($updateClose->json('redirect') ?? ''))->toStartWith(url($this->itemsUrl));
});

it('cannot reassign the owning Menu through an update', function () {
    $item = ($this->storeHome)();

    $this->twillRequest('PUT', "{$this->menuPath}/{$item->getKey()}", [
        'menu_id' => $this->otherMenu->getKey(),
        'label' => [$this->locale => 'Moved'],
        'destination_type' => 'none',
        'languages' => $this->languages,
    ])->assertStatus(422);

    expect((int) $item->refresh()->menu_id)->toBe((int) $this->menu->getKey());
});

it('keeps the reordered parent when a stale edit form is saved', function () {
    $home = ($this->storeHome)();
    $about = app(MenuItemRepository::class)->create([
        'menu_id' => $this->menu->getKey(),
        'label' => [$this->locale => 'About'],
        'destination_type' => 'none',
        'languages' => $this->languages,
    ]);
    $staleParentId = 0;

    // Another editor nests About under Home while the first editor still has the root-level form open.
    $this->twillRequest('POST', "{$this->menuPath}/reorder", ['ids' => [
        ['id' => $home->getKey(), 'children' => [['id' => $about->getKey(), 'children' => []]]],
    ]])->assertOk();

    $this->twillRequest('PUT', "{$this->menuPath}/{$about->getKey()}", ($this->twillFormPayload)([
        'label' => [$this->locale => 'About us'],
        'destination_type' => 'none',
        'open_in_new_tab' => false,
        'icon_key' => null,
    ], $staleParentId))->assertOk();

    $about->refresh();
    expect((int) $about->parent_id)->toBe((int) $home->getKey())
        ->and($about->translate($this->locale)?->label)->toBe('About us');
});

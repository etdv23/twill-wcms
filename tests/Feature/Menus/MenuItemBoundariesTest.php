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
    $this->menu = $menus->create(['slug' => 'boundary-a', 'title' => [$locale => 'Boundary A'], 'languages' => $languages]);
    $otherMenu = $menus->create(['slug' => 'boundary-b', 'title' => [$locale => 'Boundary B'], 'languages' => $languages]);

    $createItem = static function (Menu $owner, string $label) use ($items, $locale, $languages): MenuItem {
        /** @var MenuItem $item */
        $item = $items->create([
            'menu_id' => $owner->getKey(),
            'destination_type' => 'none',
            'label' => [$locale => $label],
            'languages' => $languages,
        ]);

        return $item;
    };

    $this->ownItem = $createItem($this->menu, 'Own');
    $this->foreignItem = $createItem($otherMenu, 'Foreign');
    $this->menuPath = "menus/{$this->menu->getKey()}/menuItems";
    $this->updatePayload = ['label' => [$locale => 'Hijacked'], 'destination_type' => 'none', 'languages' => $languages];

    $this->state = static fn (MenuItem $item): array => MenuItem::withTrashed()
        ->whereKey($item->getKey())
        ->first(['id', 'menu_id', 'deleted_at'])
        ?->toArray() ?? [];
});

it('uses Menu-scoped endpoints in the MenuItem listing', function (string $endpoint) {
    $listingHtml = str_replace('\/', '/', (string) $this->twillRequest('GET', $this->menuPath, json: false)->getContent());

    expect($listingHtml)->toContain(route("twill.menus.menuItems.$endpoint", ['menu' => $this->menu->getKey()], false));
})->with(['restore', 'forceDelete', 'bulkDelete', 'bulkRestore', 'bulkForceDelete', 'reorder']);

it('lists only the Menu\'s items without publication controls', function () {
    $index = $this->twillRequest('GET', $this->menuPath)->json();
    $columns = collect($index['tableColumns'] ?? [])->pluck('name');
    $filters = collect($index['tableMainFilters'] ?? $index['mainFilters'] ?? [])->pluck('slug');

    expect($columns)->not->toContain('published')
        ->and($filters->intersect(['published', 'draft'])->isEmpty())->toBeTrue()
        ->and(collect($index['tableData'] ?? [])->pluck('id')->all())->toBe([$this->ownItem->getKey()]);
});

it('hides the independent publication toggle in the MenuItem form', function () {
    $edit = (string) $this->twillRequest('GET', "{$this->menuPath}/{$this->ownItem->getKey()}/edit", json: false)->getContent();

    expect($edit)->toContain('withPublicationToggle: false');
});

it('returns 404 without changes for a cross-Menu request', function (string $action) {
    $foreignId = $this->foreignItem->getKey();
    [$method, $uri, $payload] = match ($action) {
        'show' => ['GET', "{$this->menuPath}/$foreignId", []],
        'edit' => ['GET', "{$this->menuPath}/$foreignId/edit", []],
        'update' => ['PUT', "{$this->menuPath}/$foreignId", $this->updatePayload],
        'destroy' => ['DELETE', "{$this->menuPath}/$foreignId", []],
        'restore' => ['PUT', "{$this->menuPath}/restore", ['id' => $foreignId]],
        'forceDelete' => ['PUT', "{$this->menuPath}/forceDelete", ['id' => $foreignId]],
        'bulkDelete' => ['POST', "{$this->menuPath}/bulkDelete", ['ids' => "{$this->ownItem->getKey()},$foreignId"]],
        'bulkRestore' => ['POST', "{$this->menuPath}/bulkRestore", ['ids' => (string) $foreignId]],
        'bulkForceDelete' => ['POST', "{$this->menuPath}/bulkForceDelete", ['ids' => (string) $foreignId]],
        default => throw new LogicException("Unknown case [{$action}]."),
    };
    $foreignBefore = ($this->state)($this->foreignItem);

    $this->twillRequest($method, $uri, $payload)->assertNotFound();

    expect(($this->state)($this->foreignItem))->toBe($foreignBefore)
        ->and(($this->state)($this->ownItem)['deleted_at'])->toBeNull();
})->with(['show', 'edit', 'update', 'destroy', 'restore', 'forceDelete', 'bulkDelete', 'bulkRestore', 'bulkForceDelete']);

it('returns 404 for a missing parent Menu', function () {
    $this->twillRequest('GET', 'menus/999999999/menuItems')->assertNotFound();
});

it('deletes, restores and force-deletes a MenuItem through its own Menu', function () {
    $this->twillRequest('DELETE', "{$this->menuPath}/{$this->ownItem->getKey()}")->assertOk();
    expect($this->ownItem->refresh()->trashed())->toBeTrue();

    $this->twillRequest('PUT', "{$this->menuPath}/restore", ['id' => $this->ownItem->getKey()])->assertOk();
    expect($this->ownItem->refresh()->trashed())->toBeFalse();

    $this->ownItem->delete();

    $this->twillRequest('PUT', "{$this->menuPath}/forceDelete", ['id' => $this->ownItem->getKey()])->assertOk();
    expect(MenuItem::withTrashed()->whereKey($this->ownItem->getKey())->exists())->toBeFalse();
});

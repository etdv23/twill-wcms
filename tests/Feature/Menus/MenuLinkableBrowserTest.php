<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->locale = (string) config('app.fallback_locale');
    $this->languages = [['value' => $this->locale, 'published' => true]];
    $this->menu = app(MenuRepository::class)->create([
        'slug' => 'browser',
        'title' => [$this->locale => 'Browser test'],
        'languages' => $this->languages,
    ]);
    $this->page = app(PageRepository::class)->create([
        'published' => true,
        'title' => [$this->locale => 'Linked page'],
        'languages' => $this->languages,
    ]);
    $this->items = app(MenuItemRepository::class);
    $this->relatedRowsBefore = DB::table(config('twill.related_table', 'twill_related'))->count();

    /** @var MenuItem $item */
    $item = $this->items->create([
        'menu_id' => $this->menu->getKey(),
        'destination_type' => 'entity',
        'label' => [$this->locale => 'Editor label'],
        'languages' => $this->languages,
        'browsers' => ['linkables' => [[
            'id' => $this->page->getKey(),
            'endpointType' => $this->page->getMorphClass(),
        ]]],
    ]);
    $this->item = $item->refresh();
});

it('persists the morphable Browser selection to linkable_id and linkable_type', function () {
    expect((int) $this->item->linkable_id)->toBe((int) $this->page->getKey())
        ->and($this->item->linkable_type)->toBe($this->page->getMorphClass())
        ->and($this->item->linkable)->toBeInstanceOf(Page::class);
});

it('hydrates the morphable Browser value for editing', function () {
    $formFields = $this->items->getFormFields($this->item);
    $hydrated = $formFields['browsers']['linkables'][0] ?? [];

    expect($formFields['browsers']['linkables'] ?? [])->toHaveCount(1)
        ->and((int) ($hydrated['id'] ?? 0))->toBe((int) $this->page->getKey())
        ->and($hydrated['endpointType'] ?? null)->toBe($this->page->getMorphClass());
});

it('keeps the editor-authored label when selecting an entity', function () {
    expect($this->item->translate($this->locale)?->label)->toBe('Editor label');
});

it('does not store the destination through twill_related', function () {
    expect(DB::table(config('twill.related_table', 'twill_related'))->count())->toBe($this->relatedRowsBefore);
});

it('rejects an unregistered morphable Browser type without changing the destination', function () {
    expect(fn () => $this->items->update($this->item->getKey(), [
        'destination_type' => 'entity',
        'label' => [$this->locale => 'Editor label'],
        'languages' => $this->languages,
        'browsers' => ['linkables' => [[
            'id' => $this->menu->getKey(),
            'endpointType' => $this->menu->getMorphClass(),
        ]]],
    ]))->toThrow(ValidationException::class);

    expect($this->item->refresh()->linkable_type)->toBe($this->page->getMorphClass());
});

it('loads the edit form with an empty selection when the stored entity type is stale', function (string $staleType) {
    $this->actingAsTwillSuperadmin();
    MenuItem::query()->whereKey($this->item->getKey())->update(['linkable_type' => $staleType]);
    $item = $this->item->refresh();

    expect($this->items->getFormFields($item)['browsers'] ?? [])->not->toHaveKey('linkables');

    $this->twillRequest('GET', "menus/{$this->menu->getKey()}/menuItems/{$item->getKey()}/edit", json: false)->assertOk();
})->with([
    'class that no longer exists' => ['App\\Models\\RemovedArticle'],
    'unregistered morph alias' => ['articles'],
]);

it('still shows a registered entity selection in the edit form', function () {
    expect($this->items->getFormFields($this->item)['browsers']['linkables'][0])
        ->toMatchArray(['id' => $this->page->getKey(), 'endpointType' => $this->page->getMorphClass()]);
});

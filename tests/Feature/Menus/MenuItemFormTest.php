<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();

    $this->locale = (string) config('app.fallback_locale');
    $languages = [['value' => $this->locale, 'published' => true]];
    $this->menu = app(MenuRepository::class)->create(['slug' => 'form', 'title' => [$this->locale => 'Form'], 'languages' => $languages]);
    $this->page = app(PageRepository::class)->create(['published' => true, 'title' => [$this->locale => 'Form page'], 'languages' => $languages]);
    $this->menuPath = "menus/{$this->menu->getKey()}/menuItems";
    $this->entityPayload = [
        'label' => [$this->locale => 'About'],
        'destination_type' => 'entity',
        'open_in_new_tab' => true,
        'icon_key' => 'lucide:info',
        'browsers' => ['linkables' => [['id' => $this->page->getKey(), 'endpointType' => $this->page->getMorphClass()]]],
        'languages' => $languages,
    ];

    $this->storeEntityItem = function (): MenuItem {
        $this->twillRequest('POST', $this->menuPath, $this->entityPayload)->assertOk();

        return MenuItem::query()->where('menu_id', $this->menu->getKey())->firstOrFail();
    };
});

it('renders the destination, new-tab and icon fields in the create form', function () {
    $create = $this->twillRequest('GET', "{$this->menuPath}/create", json: false);
    $createHtml = str_replace('\/', '/', (string) $create->getContent());

    $create->assertOk();
    expect($createHtml)->not->toContain('menu_id');

    foreach ([
        "name: 'destination_type'",
        '&quot;value&quot;:&quot;none&quot;',
        '&quot;value&quot;:&quot;url&quot;',
        '&quot;value&quot;:&quot;entity&quot;',
        "name: 'url'",
        ':required-field-values="\'url\'"',
        'name="linkables"',
        ':required-field-values="\'entity\'"',
        route('twill.pages.browser', absolute: false),
        "name: 'open_in_new_tab'",
        ':required-field-values=\'["url","entity"]\'',
        '<a17-icon-picker',
        'name="icon_key"',
    ] as $expected) {
        expect($createHtml)->toContain($expected);
    }
});

it('warns that deleting a MenuItem trashes its sub-items', function () {
    expect((string) $this->twillRequest('GET', $this->menuPath, json: false)->getContent())
        ->toContain('all of its sub-items will be moved to the trash')
        ->toContain('Move to trash');
});

it('does not leak the sub-item warning into another module listing', function () {
    expect((string) $this->twillRequest('GET', 'menus', json: false)->getContent())
        ->not->toContain('all of its sub-items will be moved to the trash');
});

it('saves an entity MenuItem through the admin form', function () {
    $this->twillRequest('POST', $this->menuPath, $this->entityPayload)->assertOk();
    $item = MenuItem::query()->where('menu_id', $this->menu->getKey())->first();

    expect($item)->not->toBeNull()
        ->and((int) $item->linkable_id)->toBe((int) $this->page->getKey())
        ->and($item->open_in_new_tab)->toBeTrue()
        ->and($item->icon_key)->toBe('lucide:info');
});

it('hydrates the saved entity and icon in the edit form', function () {
    $item = ($this->storeEntityItem)();
    $editHtml = str_replace('\/', '/', (string) $this->twillRequest('GET', "{$this->menuPath}/{$item->getKey()}/edit", json: false)->getContent());

    expect($editHtml)
        ->toContain((string) $this->page->getKey())
        ->toContain(trim(json_encode($this->page->getMorphClass()), '"'))
        ->toContain('Form page')
        ->toMatch('/STORE\.form\.fields\.push\(\{\s*name: [\'"]icon_key[\'"],\s*value: [\'"]lucide:info[\'"],?\s*\}\)/');
});

it('does not seed an icon value in the create form', function () {
    expect((string) $this->twillRequest('GET', "{$this->menuPath}/create", json: false)->getContent())
        ->not->toMatch('/name: [\'"]icon_key[\'"],\s*value:/');
});

it('rejects an invalid MenuItem update without changes', function (string $case) {
    $item = ($this->storeEntityItem)();
    $override = match ($case) {
        'unsafe URL' => ['destination_type' => 'url', 'url' => [$this->locale => 'javascript:alert(1)'], 'browsers' => []],
        'missing URL' => ['destination_type' => 'url', 'url' => [$this->locale => ''], 'browsers' => []],
        'missing entity' => ['destination_type' => 'entity', 'browsers' => ['linkables' => []]],
        'unregistered entity' => ['browsers' => ['linkables' => [['id' => $this->menu->getKey(), 'endpointType' => $this->menu->getMorphClass()]]]],
        'unknown destination' => ['destination_type' => 'external'],
        'missing fallback label' => ['label' => [$this->locale => '']],
        'unknown icon' => ['icon_key' => 'lucide:not-a-real-icon'],
        'raw SVG icon' => ['icon_key' => '<svg onload="alert(1)"></svg>'],
        default => throw new LogicException("Unknown case [{$case}]."),
    };

    $this->twillRequest('PUT', "{$this->menuPath}/{$item->getKey()}", $override + $this->entityPayload)->assertStatus(422);
    $item->refresh();

    expect($item->destination_type->value)->toBe('entity')
        ->and((int) $item->linkable_id)->toBe((int) $this->page->getKey())
        ->and($item->icon_key)->toBe('lucide:info');
})->with([
    'unsafe URL',
    'missing URL',
    'missing entity',
    'unregistered entity',
    'unknown destination',
    'missing fallback label',
    'unknown icon',
    'raw SVG icon',
]);

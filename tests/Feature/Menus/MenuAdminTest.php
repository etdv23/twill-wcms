<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->locale = (string) config('app.fallback_locale');
    $this->languages = [['value' => $this->locale, 'published' => true]];
    $this->slug = 'admin-menu-'.strtolower(str()->random(10));
    $this->storeMenu = fn (string $title) => $this->twillRequest('POST', 'menus', [
        'title' => [$this->locale => $title],
        'slug' => $this->slug,
        'languages' => $this->languages,
    ]);
});

it('renders the Menu listing with a title and slug create modal', function () {
    $listing = $this->twillRequest('GET', 'menus', json: false);

    $listing->assertOk();
    expect((string) $listing->getContent())
        ->toContain('name: \'slug\'')
        ->toContain('name: \'title\'');
});

it('creates a Menu and rejects a duplicate slug', function () {
    ($this->storeMenu)('Footer navigation')->assertOk();

    expect(Menu::query()->where('slug', $this->slug)->exists())->toBeTrue();

    ($this->storeMenu)('Duplicate')->assertStatus(422);
});

it('lists a Menu with its slug, publication state and item-management link', function () {
    ($this->storeMenu)('Footer navigation')->assertOk();
    $menu = Menu::query()->where('slug', $this->slug)->firstOrFail();

    $row = collect($this->twillRequest('GET', 'menus')->json('tableData') ?? [])->firstWhere('id', $menu->getKey());

    expect($row['slug'] ?? null)->toBe($this->slug)
        ->and((string) ($row['menuItems'] ?? ''))->toContain(route('twill.menus.menuItems.index', ['menu' => $menu->getKey()]))
        ->and($row['published'] ?? null)->toBeFalse();
});

it('renders the full-page Menu form with its slug and item-management action', function () {
    ($this->storeMenu)('Footer navigation')->assertOk();
    $menu = Menu::query()->where('slug', $this->slug)->firstOrFail();

    $edit = $this->twillRequest('GET', "menus/{$menu->getKey()}/edit", json: false);

    $edit->assertOk();
    expect((string) $edit->getContent())
        ->toContain('Manage Menu Items')
        ->toContain(route('twill.menus.menuItems.index', ['menu' => $menu->getKey()]))
        ->toContain($this->slug);
});

it('updates the Menu title and publication state while keeping its slug', function () {
    ($this->storeMenu)('Footer navigation')->assertOk();
    $menu = Menu::query()->where('slug', $this->slug)->firstOrFail();

    $this->twillRequest('PUT', "menus/{$menu->getKey()}", [
        'title' => [$this->locale => 'Renamed footer'],
        'slug' => $this->slug,
        'published' => true,
        'languages' => $this->languages,
    ])->assertOk();
    $menu->refresh();

    expect($menu->published)->toBeTrue()
        ->and($menu->slug)->toBe($this->slug)
        ->and($menu->translate($this->locale)?->title)->toBe('Renamed footer');
});

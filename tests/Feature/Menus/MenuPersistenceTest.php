<?php

use Etdv\Wcms\Twill\Capsules\Menus\Http\Requests\MenuRequest;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    $this->locale = (string) config('app.fallback_locale');
    $this->languages = [['value' => $this->locale, 'published' => true]];
    $this->repository = app(MenuRepository::class);

    $request = MenuRequest::create('/admin/menus', 'POST');
    $this->app->instance('request', $request);
    $request->setContainer($this->app);
    $request->setRedirector($this->app->make('redirect'));
    $this->request = $request;

    $this->validData = [
        'published' => false,
        'slug' => 'integration-menu',
        'title' => [$this->locale => 'Main navigation'],
    ];
    $this->validates = fn (array $data): bool => Validator::make($data, $this->request->rulesForCreate())->passes();
    $this->createMenu = fn (): Menu => $this->repository->create([...$this->validData, 'languages' => $this->languages]);
});

it('accepts a valid Menu payload', function () {
    expect(($this->validates)($this->validData))->toBeTrue();
});

it('rejects an invalid Menu payload', function (string $case) {
    $invalidData = match ($case) {
        'unsafe slug' => [...$this->validData, 'slug' => 'Not URL Safe'],
        'empty title' => [...$this->validData, 'title' => [$this->locale => '']],
        default => throw new LogicException("Unknown case [{$case}]."),
    };

    expect(($this->validates)($invalidData))->toBeFalse();
})->with(['unsafe slug', 'empty title']);

it('persists publication, slug and translation data on create', function () {
    $menu = ($this->createMenu)();

    expect($menu->slug)->toBe('integration-menu')
        ->and($menu->published)->toBeFalse()
        ->and($menu->translate($this->locale)?->title)->toBe('Main navigation');
});

it('reserves the slug of an active Menu', function () {
    ($this->createMenu)();

    expect(($this->validates)($this->validData))->toBeFalse();
});

it('keeps the slug when updating the title and publication state', function () {
    $menu = ($this->createMenu)();

    $this->repository->update($menu->getKey(), [
        'published' => true,
        'title' => [$this->locale => 'Primary navigation'],
        'languages' => $this->languages,
    ]);
    $menu->refresh();

    expect($menu->slug)->toBe('integration-menu')
        ->and($menu->published)->toBeTrue()
        ->and($menu->translate($this->locale)?->title)->toBe('Primary navigation');
});

it('reserves the slug of a soft-deleted Menu', function () {
    ($this->createMenu)()->delete();

    expect(($this->validates)($this->validData))->toBeFalse();
});

it('releases the old slug of an explicitly renamed Menu', function () {
    $menu = ($this->createMenu)();
    $menu->delete();
    $menu->restore();

    $this->repository->update($menu->getKey(), [
        'slug' => 'integration-menu-renamed',
        'title' => [$this->locale => 'Primary navigation'],
        'languages' => $this->languages,
    ]);

    expect(($this->validates)($this->validData))->toBeTrue();
});

it('permanently deletes a Menu', function () {
    $menu = ($this->createMenu)();

    $menu->fresh()->forceDelete();

    expect(Menu::withTrashed()->whereKey($menu->getKey())->exists())->toBeFalse();
});

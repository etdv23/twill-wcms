<?php

use A17\Twill\Facades\TwillCapsules;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;

it('discovers the Menus capsule models and repositories', function () {
    $capsule = TwillCapsules::getCapsuleForModule('menus');

    expect($capsule->getModel())->toBe(Menu::class)
        ->and($capsule->getRepositoryClass())->toBe(MenuRepository::class)
        ->and(app(MenuRepository::class)->getBaseModel())->toBeInstanceOf(Menu::class)
        ->and(app(MenuItemRepository::class)->getBaseModel())->toBeInstanceOf(MenuItem::class);
});

it('registers the Menus capsule route', function (string $routeName) {
    $routes = collect(app('router')->getRoutes()->getRoutes());

    expect($routes->contains(fn ($route): bool => $route->getName() === $routeName))->toBeTrue();
})->with([
    'twill.menus.index',
    'twill.menus.menuItems.index',
    'twill.menus.menuItems.create',
]);

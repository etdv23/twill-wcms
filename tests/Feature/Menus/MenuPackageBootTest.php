<?php

use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

it('memoizes resolved menus within a request but not across requests in a long-running container', function () {
    $locale = (string) config('app.fallback_locale');
    $languages = [['value' => $locale, 'published' => true]];
    $menu = app(MenuRepository::class)->create(['slug' => 'boot', 'published' => true, 'title' => [$locale => 'Boot'], 'languages' => $languages]);
    $item = app(MenuItemRepository::class)->create([
        'menu_id' => $menu->getKey(),
        'destination_type' => 'none',
        'label' => [$locale => 'Before'],
        'languages' => $languages,
    ]);

    $probe = Route::get('/__wcms-menu-boot/{slug}', static function (string $slug): array {
        $resolver = app(MenuResolver::class);
        $menu = $resolver->resolve($slug);

        return [
            'label' => $menu?->items[0]->label,
            'resolver' => spl_object_id($resolver),
            'memoized' => $resolver->resolve($slug) === $menu && app(MenuResolver::class) === $resolver,
        ];
    });
    // Routes match in registration order, so put the probe ahead of the host's catch-all Page route.
    $routes = new RouteCollection;
    $routes->add($probe);
    foreach ($this->app['router']->getRoutes()->getRoutes() as $route) {
        if ($route !== $probe) {
            $routes->add($route);
        }
    }
    $this->app['router']->setRoutes($routes);

    $first = $this->get('/__wcms-menu-boot/boot')->assertOk()->json();
    $item->translations()->where('locale', $locale)->update(['label' => 'After']);

    // Octane and queue workers call this between requests and jobs in one long-running container.
    $this->app->forgetScopedInstances();
    $second = $this->get('/__wcms-menu-boot/boot')->assertOk()->json();

    expect($first['label'])->toBe('Before')
        ->and($first['memoized'])->toBeTrue()
        ->and($second['memoized'])->toBeTrue()
        ->and($second['label'])->toBe('After');
});

<?php

use Etdv\Wcms\Icons\IconRegistry;
use Etdv\Wcms\ServiceProvider;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\PageLinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver;
use Etdv\Wcms\Twill\Capsules\Menus\Support\MenuUrlPolicy;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Illuminate\Support\Facades\Blade;

it('registers the package service as a singleton', function (string $singleton) {
    expect(app($singleton))->toBe(app($singleton));
})->with([
    IconRegistry::class,
    LinkableModuleRegistry::class,
    MenuUrlPolicy::class,
]);

it('registers the default Lucide collection and Page linkable adapter', function () {
    expect(app(IconRegistry::class)->find('lucide:house'))->not->toBeNull()
        ->and(app(LinkableModuleRegistry::class)->forModel(Page::class))->toBeInstanceOf(PageLinkableModule::class);
});

it('binds MenuResolver per request with an injected MenuRepository', function () {
    $scopedInstances = (new ReflectionProperty($this->app, 'scopedInstances'))->getValue($this->app);
    $repositoryType = (string) (new ReflectionParameter([MenuResolver::class, '__construct'], 'menus'))->getType();

    expect($scopedInstances)->toContain(MenuResolver::class)
        ->and(app(MenuResolver::class))->toBe(app(MenuResolver::class))
        ->and($repositoryType)->toBe(MenuRepository::class);
});

it('registers the <x-wcms-icon> Blade component', function () {
    expect(Blade::render('<x-wcms-icon key="lucide:house" />'))->toContain('<svg');
});

it('publishes the package Vue components directory for Twill builds', function () {
    $componentSources = array_keys(ServiceProvider::pathsToPublish(ServiceProvider::class, 'components'));

    expect($componentSources)->toHaveCount(1)
        ->and($componentSources[0].'/IconPicker.vue')->toBeFile();
});

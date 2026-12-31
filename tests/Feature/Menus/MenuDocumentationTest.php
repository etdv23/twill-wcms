<?php

use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Illuminate\Support\Facades\Blade;

beforeEach(function () {
    $documentation = (string) file_get_contents(__DIR__.'/../../../.agents/skills/twill-wcms-menus/references/rendering.md');
    preg_match_all('/```(php|blade)\n(.*?)```/s', $documentation, $blocks, PREG_SET_ORDER);
    [[, , $this->resolveExample], [, , $this->menuTemplate], [, , $this->partialTemplate]] = $blocks;

    $locale = (string) config('app.fallback_locale');
    $this->otherLocale = collect(getLocales())->first(static fn (string $candidate): bool => $candidate !== $locale);
    $languages = [['value' => $locale, 'published' => true], ['value' => $this->otherLocale, 'published' => true]];
    $this->slug = 'menu-docs-'.strtolower(str()->random(10));
    $items = app(MenuItemRepository::class);
    $menu = app(MenuRepository::class)->create([
        'slug' => $this->slug,
        'published' => true,
        'title' => [$locale => 'Main navigation'],
        'languages' => $languages,
    ]);

    $items->create([
        'menu_id' => $menu->getKey(),
        'destination_type' => 'url',
        'url' => [$locale => 'https://example.com/docs'],
        'open_in_new_tab' => true,
        'icon_key' => 'lucide:house',
        'label' => [$locale => 'Docs', $this->otherLocale => 'Tài liệu'],
        'languages' => $languages,
    ]);
    $group = $items->create([
        'menu_id' => $menu->getKey(),
        'destination_type' => 'none',
        'label' => [$locale => 'Company'],
        'languages' => $languages,
    ]);
    $items->create([
        'menu_id' => $menu->getKey(),
        'parent_id' => $group->getKey(),
        'destination_type' => 'url',
        'url' => [$locale => '/about'],
        'label' => [$locale => 'About'],
        'languages' => $languages,
    ]);
});

it('resolves the seeded Menu with the documented resolver example', function () {
    $resolved = (static function (string $code) {
        return eval($code.' return [$menu ?? null, $vietnameseMenu ?? null];');
    })(str_replace(['<?php', "'main-navigation'", "'vi'"], ['', "'{$this->slug}'", "'{$this->otherLocale}'"], $this->resolveExample));

    expect($resolved[0]?->items[0]->label)->toBe('Docs')
        ->and($resolved[1]?->items[0]->label)->toBe('Tài liệu')
        ->and($resolved[1]->items[1]->label)->toBe('Company');
});

it('renders the seeded Menu with the documented templates', function () {
    $viewPath = '/tmp/opencode/wcms-menu-docs-views-'.$this->slug;

    try {
        mkdir($viewPath.'/partials', recursive: true);
        file_put_contents($viewPath.'/partials/menu-items.blade.php', $this->partialTemplate);
        $this->app['view']->getFinder()->prependLocation($viewPath);

        $html = preg_replace('/\s+/', ' ', Blade::render(str_replace("'main-navigation'", "'{$this->slug}'", $this->menuTemplate)));

        expect($html)
            ->toContain('<nav aria-label="Main navigation">')
            ->toContain('<a href="https://example.com/docs" target="_blank" rel="noopener noreferrer" >')
            ->toContain('<svg')
            ->toContain('Docs </a>')
            ->toContain('<span>Company</span> <ul> <li> <a href="/about" >');
    } finally {
        @unlink($viewPath.'/partials/menu-items.blade.php');
        @rmdir($viewPath.'/partials');
        @rmdir($viewPath);
    }
});

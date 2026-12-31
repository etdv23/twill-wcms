<?php

use A17\Twill\Facades\TwillUtil;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $locale = (string) config('app.fallback_locale');
    $languages = [['value' => $locale, 'published' => true]];
    config(['translatable.locales' => [$locale, 'fr']]);
    $pageLanguages = [...$languages, ['value' => 'fr', 'published' => true]];
    $menus = app(MenuRepository::class);
    $items = app(MenuItemRepository::class);
    $pages = app(PageRepository::class);

    $this->locale = $locale;
    $this->menus = $menus;

    $createMenu = static fn (string $slug, bool $published) => $menus->create([
        'slug' => $slug,
        'published' => $published,
        'title' => [$locale => ucfirst($slug)],
        'languages' => $languages,
    ]);
    $createItem = static function (Menu $menu, string $label, array $fields = []) use ($items, $locale, $languages): MenuItem {
        /** @var MenuItem $item */
        $item = $items->create($fields + [
            'menu_id' => $menu->getKey(),
            'destination_type' => 'none',
            'label' => [$locale => $label],
            'languages' => $languages,
        ]);

        return $item;
    };

    $this->published = $createMenu('aggregate', true);
    $this->unpublished = $createMenu('aggregate-draft', false);
    $this->deleted = $createMenu('aggregate-deleted', true);
    $other = $createMenu('aggregate-other', true);
    $this->parentPage = $pages->create(['published' => true, 'public' => true, 'title' => [$locale => 'Parent', 'fr' => 'Famille'], 'languages' => $pageLanguages]);
    $this->childPage = $pages->create(['published' => true, 'public' => true, 'title' => [$locale => 'Child', 'fr' => 'Enfant'], 'languages' => $pageLanguages]);
    $this->childPage->appendToNode($this->parentPage)->save();

    $this->first = $createItem($this->published, 'First');
    $this->entity = $createItem($this->published, 'Entity', [
        'destination_type' => 'entity',
        'browsers' => ['linkables' => [['id' => $this->childPage->getKey(), 'endpointType' => $this->childPage->getMorphClass()]]],
    ]);
    $this->unregistered = $createItem($this->published, 'Unregistered');
    MenuItem::query()->whereKey($this->unregistered->getKey())->update([
        'destination_type' => 'entity',
        'linkable_type' => 'Etdv\\Wcms\\Missing\\RemovedModel',
        'linkable_id' => 1,
    ]);
    $createItem($other, 'Foreign');
    $this->deleted->delete();
});

it('returns no aggregate for a missing, unpublished or deleted Menu', function () {
    foreach (['missing', $this->unpublished->slug, $this->deleted->slug] as $unavailableSlug) {
        expect($this->menus->findPublishedAggregate($unavailableSlug))->toBeNull("The unavailable Menu [$unavailableSlug] returned an aggregate.");
    }
});

it('loads exactly the Menu\'s ordered items', function () {
    $aggregate = $this->menus->findPublishedAggregate($this->published->slug);

    expect($aggregate)->not->toBeNull()
        ->and($aggregate->menuItems->pluck('id')->all())
        ->toBe([$this->first->getKey(), $this->entity->getKey(), $this->unregistered->getKey()]);
});

it('eager-loads translations and registered targets without further queries', function () {
    config(['twill-wcms.pages.url_prefix' => '/company/']);
    $expectedUrl = '/company/famille/enfant';
    $queries = 0;
    DB::listen(static function () use (&$queries): void {
        $queries++;
    });
    $aggregate = $this->menus->findPublishedAggregate($this->published->slug);
    $aggregateQueries = $queries;

    Model::preventLazyLoading();

    try {
        $title = $aggregate->translations->firstWhere('locale', $this->locale)?->title;
        $labels = $aggregate->menuItems->map(fn (MenuItem $item) => $item->translations->firstWhere('locale', $this->locale)?->label)->all();
        $linkedPage = $aggregate->menuItems[1]->linkable;
        $pageUrl = app(LinkableModuleRegistry::class)->forModel(Page::class)->url($linkedPage, 'fr');
    } finally {
        Model::preventLazyLoading(false);
    }

    expect($title)->toBe('Aggregate')
        ->and($labels)->toBe(['First', 'Entity', 'Unregistered'])
        ->and($linkedPage)->toBeInstanceOf(Page::class)
        ->and($pageUrl)->toBe($expectedUrl)
        ->and($aggregate->menuItems[0]->linkable)->toBeNull()
        ->and($aggregate->menuItems[2]->linkable)->toBeNull()
        ->and($queries)->toBe($aggregateQueries);
});

it('uses the same Page paths for menu targets and stored rich-text links', function (
    string $prefix,
    string $parentPath,
    string $childPath,
) {
    config(['app.url' => 'https://example.test', 'twill-wcms.pages.url_prefix' => $prefix]);
    app()->setLocale('fr');
    $adapter = app(LinkableModuleRegistry::class)->forModel(Page::class);

    foreach ([[$this->parentPage, $parentPath], [$this->childPage, $childPath]] as [$page, $path]) {
        $link = '#twillInternalLink::'.$page->getMorphClass().'#'.$page->getKey();

        expect($adapter->url($page->fresh(), 'fr'))->toBe($path)
            ->and(TwillUtil::parseInternalLinks($link))->toBe('https://example.test'.$path);
    }
})->with([
    'site root' => ['', '/famille', '/famille/enfant'],
    'custom prefix' => ['/company/', '/company/famille', '/company/famille/enfant'],
]);

it('does not load a soft-deleted target into the aggregate', function () {
    $this->childPage->delete();

    expect($this->menus->findPublishedAggregate($this->published->slug)?->menuItems[1]->linkable)->toBeNull();
});

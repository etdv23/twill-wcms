<?php

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItemTranslation;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\ResolvedMenuItem;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $locale = (string) config('app.fallback_locale');
    $otherLocale = collect(getLocales())->first(static fn (string $candidate): bool => $candidate !== $locale);
    $languages = [['value' => $locale, 'published' => true], ['value' => $otherLocale, 'published' => true]];
    $this->locale = $locale;
    $this->otherLocale = $otherLocale;

    $this->warnings = collect();
    Event::listen(MessageLogged::class, function (MessageLogged $event): void {
        if ($event->level === 'warning') {
            $this->warnings->push($event->context);
        }
    });

    $placeholderUrls = [];
    app(LinkableModuleRegistry::class)->register(new class($placeholderUrls) implements LinkableModule
    {
        public function __construct(private array &$urls) {}

        public function modelClass(): string
        {
            return Menu::class;
        }

        public function label(): string
        {
            return 'Placeholder';
        }

        public function moduleName(): string
        {
            return 'menus';
        }

        public function eagerLoads(): array
        {
            return [];
        }

        public function isAvailable(Model $model, string $locale): bool
        {
            return true;
        }

        public function url(Model $model, string $locale): ?string
        {
            return $this->urls[$model->getKey()] ?? null;
        }
    });

    $menus = app(MenuRepository::class);
    $items = app(MenuItemRepository::class);
    $pages = app(PageRepository::class);
    $menu = $menus->create(['slug' => 'destinations', 'published' => true, 'title' => [$locale => 'Destinations'], 'languages' => $languages]);
    $hashTarget = $menus->create(['slug' => 'hash', 'title' => [$locale => 'Hash'], 'languages' => $languages]);
    $emptyTarget = $menus->create(['slug' => 'empty', 'title' => [$locale => 'Empty'], 'languages' => $languages]);
    $placeholderUrls[$hashTarget->getKey()] = '#';
    $placeholderUrls[$emptyTarget->getKey()] = '  ';
    $livePage = $pages->create(['published' => true, 'public' => true, 'title' => [$locale => 'Live', $otherLocale => 'Song'], 'languages' => $languages]);
    $draftPage = $pages->create(['published' => false, 'public' => true, 'title' => [$locale => 'Draft'], 'languages' => $languages]);
    $deletedPage = $pages->create(['published' => true, 'public' => true, 'title' => [$locale => 'Deleted'], 'languages' => $languages]);
    $this->menu = $menu;
    $this->livePage = $livePage;

    $createItem = static function (string $label, array $fields = []) use ($items, $menu, $locale, $languages): MenuItem {
        /** @var MenuItem $item */
        $item = $items->create($fields + [
            'menu_id' => $menu->getKey(),
            'destination_type' => 'none',
            'label' => [$locale => $label],
            'languages' => $languages,
        ]);

        return $item;
    };
    $entity = static fn (Model $target, bool $newTab = false): array => [
        'destination_type' => 'entity',
        'open_in_new_tab' => $newTab,
        'browsers' => ['linkables' => [['id' => $target->getKey(), 'endpointType' => $target->getMorphClass()]]],
    ];
    $forceEntity = static fn (MenuItem $item, string $type, int $id) => MenuItem::query()->whereKey($item->getKey())
        ->update(['destination_type' => 'entity', 'linkable_type' => $type, 'linkable_id' => $id]);

    $createItem('Custom new tab', ['destination_type' => 'url', 'open_in_new_tab' => true, 'url' => [$locale => '/contact', $otherLocale => '/lien-he']]);
    $createItem('Custom same tab', ['destination_type' => 'url', 'url' => [$locale => 'https://example.com']]);
    $invalid = $createItem('Invalid custom', ['destination_type' => 'url', 'url' => [$locale => '/safe']]);
    MenuItemTranslation::query()->where('menu_item_id', $invalid->getKey())->where('locale', $locale)->update(['url' => 'javascript:alert(1)']);
    $createItem('Child of invalid', ['parent_id' => $invalid->getKey()]);
    $createItem('Live page', $entity($livePage, true));
    $draft = $createItem('Draft page', $entity($livePage));
    $forceEntity($draft, $draftPage->getMorphClass(), $draftPage->getKey());
    $deleted = $createItem('Deleted page', $entity($deletedPage, true));
    $createItem('Child of deleted', ['parent_id' => $deleted->getKey()]);
    $missing = $createItem('Missing page', $entity($livePage));
    $forceEntity($missing, $livePage->getMorphClass(), 999999999);
    $unregistered = $createItem('Unregistered', $entity($livePage));
    $forceEntity($unregistered, 'Etdv\\Wcms\\Missing\\RemovedModel', 1);
    $hash = $createItem('Hash placeholder', $entity($livePage));
    $forceEntity($hash, $hashTarget->getMorphClass(), $hashTarget->getKey());
    $empty = $createItem('Empty placeholder', $entity($livePage));
    $forceEntity($empty, $emptyTarget->getMorphClass(), $emptyTarget->getKey());
    $grouping = $createItem('Grouping');
    MenuItem::query()->whereKey($grouping->getKey())->update(['open_in_new_tab' => true]);
    $deletedPage->delete();

    $this->unavailableItemIds = collect([$invalid, $draft, $deleted, $missing, $unregistered, $hash, $empty])->map->getKey()->sort()->values()->all();
    $this->resolve = fn (string $resolveLocale) => collect(app(MenuResolver::class)->resolve($menu->slug, $resolveLocale)->items)->keyBy('label');
});

it('resolves each destination to its URL, target and rel', function () {
    $resolved = ($this->resolve)($this->locale);
    $pageUrl = '/'.$this->livePage->getSlug($this->locale);
    $attributes = static fn (ResolvedMenuItem $item): array => [$item->url, $item->target, $item->rel];

    foreach ([
        'Custom new tab' => ['/contact', '_blank', 'noopener noreferrer'],
        'Custom same tab' => ['https://example.com', null, null],
        'Invalid custom' => [null, null, null],
        'Live page' => [$pageUrl, '_blank', 'noopener noreferrer'],
        'Draft page' => [null, null, null],
        'Deleted page' => [null, null, null],
        'Missing page' => [null, null, null],
        'Unregistered' => [null, null, null],
        'Hash placeholder' => [null, null, null],
        'Empty placeholder' => [null, null, null],
        'Grouping' => [null, null, null],
    ] as $label => $expected) {
        expect($resolved)->toHaveKey($label)
            ->and($attributes($resolved[$label]))->toBe($expected, "Destination [$label] resolved incorrectly.");
    }
});

it('preserves the children of unavailable destinations', function () {
    $resolved = ($this->resolve)($this->locale);

    expect($resolved['Invalid custom']->children[0]->label)->toBe('Child of invalid')
        ->and($resolved['Deleted page']->children[0]->label)->toBe('Child of deleted');
});

it('diagnoses each unavailable destination exactly once with context', function () {
    ($this->resolve)($this->locale);

    expect(collect($this->warnings)->pluck('menu_item_id')->sort()->values()->all())->toBe($this->unavailableItemIds);

    foreach ($this->warnings as $context) {
        expect($context['menu'] ?? null)->toBe($this->menu->slug)
            ->and($context['locale'] ?? null)->toBe($this->locale)
            ->and($context['destination_type'] ?? null)->not->toBeNull();
    }
});

it('localizes custom and entity URLs with fallback', function () {
    $localized = ($this->resolve)($this->otherLocale);

    expect($localized['Custom new tab']->url)->toBe('/lien-he')
        ->and($localized['Custom same tab']->url)->toBe('https://example.com')
        ->and($localized['Live page']->url)->toBe('/'.$this->livePage->getSlug($this->otherLocale));
});

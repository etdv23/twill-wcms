<?php

use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\ResolvedMenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Services\MenuTreeManager;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $locale = (string) config('app.fallback_locale');
    $otherLocale = collect(getLocales())->first(static fn (string $candidate): bool => $candidate !== $locale);
    $this->locale = $locale;
    $this->otherLocale = $otherLocale;

    expect($otherLocale)->not->toBeNull('The menu resolver test requires a second configured locale.');

    $languages = [['value' => $locale, 'published' => true], ['value' => $otherLocale, 'published' => true]];
    $menus = app(MenuRepository::class);
    $this->items = app(MenuItemRepository::class);
    $this->languages = $languages;

    $this->warnings = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event): void {
        if ($event->level === 'warning') {
            $this->warnings[] = [$event->message, $event->context];
        }
    });

    $this->menu = $menus->create([
        'slug' => 'resolver',
        'published' => true,
        'title' => [$locale => 'Main navigation', $otherLocale => ''],
        'languages' => $languages,
    ]);
    $otherMenu = $menus->create([
        'slug' => 'resolver-other',
        'published' => true,
        'title' => [$locale => 'Other'],
        'languages' => $languages,
    ]);

    $this->createItem = function (Menu $owner, array $label): MenuItem {
        /** @var MenuItem $item */
        $item = $this->items->create([
            'menu_id' => $owner->getKey(),
            'destination_type' => 'none',
            'label' => $label,
            'languages' => $this->languages,
        ]);

        return $item;
    };

    $this->first = ($this->createItem)($this->menu, [$locale => 'First', $otherLocale => 'Đầu tiên']);
    $second = ($this->createItem)($this->menu, [$locale => 'Second']);
    $third = ($this->createItem)($this->menu, [$locale => 'Third', $otherLocale => 'Thứ ba']);
    $levelTwo = ($this->createItem)($this->menu, [$locale => 'Level 2']);
    $levelThree = ($this->createItem)($this->menu, [$locale => 'Level 3']);
    $this->levelFour = ($this->createItem)($this->menu, [$locale => 'Level 4']);
    ($this->createItem)($otherMenu, [$locale => 'Foreign']);

    app(MenuTreeManager::class)->reorder($this->menu, [
        ['id' => $third->getKey(), 'children' => [
            ['id' => $levelTwo->getKey(), 'children' => [
                ['id' => $levelThree->getKey(), 'children' => [
                    ['id' => $this->levelFour->getKey(), 'children' => []],
                ]],
            ]],
        ]],
        ['id' => $this->first->getKey(), 'children' => []],
        ['id' => $second->getKey(), 'children' => []],
    ]);

    $this->app->setLocale($otherLocale);

    $this->queries = 0;
    $this->countQueries = function (): void {
        DB::listen(function (): void {
            $this->queries++;
        });
    };
});

afterEach(function () {
    $this->app->setLocale($this->locale);
});

it('resolves the current locale with per-value fallback and scoped tree order', function () {
    $labels = static function (array $resolvedItems) use (&$labels): array {
        return array_map(
            static fn (ResolvedMenuItem $item): array => $item->hasChildren() ? [$item->label => $labels($item->children)] : [$item->label],
            $resolvedItems,
        );
    };

    $resolved = app(MenuResolver::class)->resolve(strtoupper(' resolver '));

    expect($resolved?->locale)->toBe($this->otherLocale)
        ->and($resolved->slug)->toBe('resolver')
        ->and($resolved->title)->toBe('Main navigation')
        ->and($labels($resolved->items))->toBe([
            ['Thứ ba' => [['Level 2' => [['Level 3' => [['Level 4']]]]]]],
            ['Đầu tiên'],
            ['Second'],
        ]);
});

it('uses an explicit locale', function () {
    $explicit = app(MenuResolver::class)->resolve('resolver', $this->locale);

    expect($explicit?->locale)->toBe($this->locale)
        ->and($explicit->items[0]->label)->toBe('Third')
        ->and($explicit->items[1]->label)->toBe('First');
});

it('memoizes repeated resolution within one request', function () {
    $resolved = app(MenuResolver::class)->resolve('resolver');
    ($this->countQueries)();

    expect(app(MenuResolver::class)->resolve('resolver'))->toBe($resolved)
        ->and($this->queries)->toBe(0);
});

it('memoizes a missing Menu result', function () {
    ($this->countQueries)();
    $missingResolver = app(MenuResolver::class);
    $missingResolver->resolve('missing');
    $queriesAfterMissing = $this->queries;

    expect($missingResolver->resolve('missing'))->toBeNull()
        ->and($this->queries)->toBe($queriesAfterMissing);
});

describe('after the tree is changed', function () {
    beforeEach(function () {
        $this->resolved = app(MenuResolver::class)->resolve('resolver');

        $this->fifth = ($this->createItem)($this->menu, [$this->locale => 'Level 5']);
        $sixth = ($this->createItem)($this->menu, [$this->locale => 'Level 6']);
        MenuItem::query()->whereKey($this->fifth->getKey())->update(['parent_id' => $this->levelFour->getKey()]);
        MenuItem::query()->whereKey($sixth->getKey())->update(['parent_id' => $this->fifth->getKey()]);
        $this->items->update($this->first->getKey(), [
            'label' => [$this->locale => 'First renamed', $this->otherLocale => 'Đầu tiên mới'],
            'languages' => $this->languages,
        ]);
    });

    it('keeps the memoized result unchanged within the same request', function () {
        expect(app(MenuResolver::class)->resolve('resolver')->items[1]->label)->toBe('Đầu tiên');
    });

    describe('in a later request', function () {
        beforeEach(function () {
            // Laravel discards scoped instances between requests and queue jobs.
            $this->app->forgetScopedInstances();
            $this->warnings = [];
            $this->fresh = app(MenuResolver::class)->resolve('resolver');
        });

        it('does not reuse a stale resolved Menu', function () {
            expect($this->fresh)->not->toBe($this->resolved)
                ->and($this->fresh->items[1]->label)->toBe('Đầu tiên mới');
        });

        it('does not expose items below level four', function () {
            $levelFourResolved = $this->fresh->items[0]->children[0]->children[0]->children[0];

            expect($levelFourResolved->label)->toBe('Level 4')
                ->and($levelFourResolved->hasChildren())->toBeFalse();
        });

        it('diagnoses the depth invariant violation', function () {
            $depthWarning = collect($this->warnings)->first(static fn (array $warning): bool => str_contains($warning[0], 'maximum depth'));

            expect($depthWarning)->not->toBeNull()
                ->and($depthWarning[1]['menu'])->toBe('resolver')
                ->and($depthWarning[1]['excluded_item_ids'])->toBe([$this->fifth->getKey()]);
        });
    });
});

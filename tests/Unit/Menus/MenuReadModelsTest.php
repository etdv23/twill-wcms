<?php

use Etdv\Wcms\Twill\Capsules\Menus\Resolution\ResolvedMenu;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\ResolvedMenuItem;

beforeEach(function () {
    $this->grandchild = new ResolvedMenuItem('Team', '/about/team');
    $this->child = new ResolvedMenuItem('About', '/about', '_blank', 'noopener noreferrer', 'lucide:info', [5 => $this->grandchild]);
    $this->group = new ResolvedMenuItem('Group');
    $this->menu = new ResolvedMenu('main', 'Main navigation', 'en', [3 => $this->child, 7 => $this->group]);
});

it('exposes the resolved Menu data shape with a list of items', function () {
    expect($this->menu->slug)->toBe('main')
        ->and($this->menu->title)->toBe('Main navigation')
        ->and($this->menu->locale)->toBe('en')
        ->and($this->menu->items)->toBe([$this->child, $this->group])
        ->and($this->menu->isEmpty())->toBeFalse();
});

it('exposes the resolved MenuItem data shape with a list of children', function () {
    expect($this->child->label)->toBe('About')
        ->and($this->child->url)->toBe('/about')
        ->and($this->child->target)->toBe('_blank')
        ->and($this->child->rel)->toBe('noopener noreferrer')
        ->and($this->child->iconKey)->toBe('lucide:info')
        ->and($this->child->children)->toBe([$this->grandchild])
        ->and($this->child->isLink())->toBeTrue()
        ->and($this->child->hasChildren())->toBeTrue();
});

it('exposes no link data on a non-clickable resolved MenuItem', function () {
    expect($this->group->isLink())->toBeFalse()
        ->and($this->group->hasChildren())->toBeFalse()
        ->and($this->group->target)->toBeNull()
        ->and($this->group->rel)->toBeNull()
        ->and($this->group->iconKey)->toBeNull();
});

it('exposes only rendering fields as public properties', function () {
    $publicProperties = static fn (object $object): array => array_map(
        static fn (ReflectionProperty $property): string => $property->getName(),
        (new ReflectionClass($object))->getProperties(ReflectionProperty::IS_PUBLIC),
    );

    expect($publicProperties($this->menu))->toBe(['items', 'slug', 'title', 'locale'])
        ->and($publicProperties($this->child))->toBe(['children', 'label', 'url', 'target', 'rel', 'iconKey']);
});

it('cannot be mutated', function (Closure $mutation) {
    expect(fn () => $mutation($this->menu, $this->child, $this->group))
        ->toThrow(Error::class, 'readonly');
})->with([
    'menu title' => static function (ResolvedMenu $menu): void {
        // @phpstan-ignore property.readOnlyAssignOutOfClass (the test asserts that PHP rejects this write)
        $menu->title = 'Changed';
    },
    'menu items' => static function (ResolvedMenu $menu, ResolvedMenuItem $child, ResolvedMenuItem $group): void {
        // @phpstan-ignore property.readOnlyAssignOutOfClass (the test asserts that PHP rejects this write)
        $menu->items[] = $group;
    },
    'item url' => static function (ResolvedMenu $menu, ResolvedMenuItem $child): void {
        // @phpstan-ignore property.readOnlyAssignOutOfClass (the test asserts that PHP rejects this write)
        $child->url = 'javascript:alert(1)';
    },
    'item children' => static function (ResolvedMenu $menu, ResolvedMenuItem $child, ResolvedMenuItem $group): void {
        // @phpstan-ignore property.readOnlyAssignOutOfClass (the test asserts that PHP rejects this write)
        $child->children[] = $group;
    },
]);

it('does not change when a copied child list is modified', function () {
    $children = $this->child->children;
    $children[] = $this->group;

    expect($this->child->children)->toHaveCount(1);
});

it('rejects non-item children', function (Closure $invalidConstruction) {
    expect($invalidConstruction)->toThrow(InvalidArgumentException::class);
})->with([
    // @phpstan-ignore argument.type (the test asserts that the constructor rejects a non-item)
    'menu item list' => static fn () => new ResolvedMenu('main', 'Main', 'en', ['not an item']),
    // @phpstan-ignore argument.type (the test asserts that the constructor rejects a non-item)
    'item children' => static fn () => new ResolvedMenuItem('Item', children: [new stdClass]),
]);

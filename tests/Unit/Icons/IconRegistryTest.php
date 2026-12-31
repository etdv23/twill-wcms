<?php

use Etdv\Wcms\Icons\IconCollection;
use Etdv\Wcms\Icons\IconDefinition;
use Etdv\Wcms\Icons\IconKey;
use Etdv\Wcms\Icons\IconRegistry;

function iconsCustomCollection(): IconCollection
{
    return new class implements IconCollection
    {
        public function namespace(): string
        {
            return 'custom';
        }

        public function label(): string
        {
            return 'Custom';
        }

        public function icons(): array
        {
            return [$this->find('star')];
        }

        public function find(string $name): ?IconDefinition
        {
            return $name === 'star'
                ? new IconDefinition('custom:star', 'star', 'Star', 'custom-star', ['favorite'])
                : null;
        }
    };
}

it('provides the default Lucide icon catalog', function () {
    $registry = app(IconRegistry::class);
    $house = $registry->find('lucide:house');

    expect($house?->key)->toBe('lucide:house')
        ->and($house->bladeIcon)->toBe('lucide-house')
        ->and(count($registry->collection('lucide')?->icons() ?? []))->toBeGreaterThanOrEqual(1000);
});

it('round-trips well-formed icon keys', function (string $key) {
    expect((string) IconKey::parse($key))->toBe($key);
})->with(['lucide:house', 'custom:arrow.left', 'set-2:icon-2']);

it('rejects malformed icon keys', function (string $key) {
    expect(IconKey::tryParse($key))->toBeNull();
})->with(['', 'lucide', ':house', 'lucide:', 'Lucide:house', 'lucide:bad icon', 'lucide:one:two', '<svg>:house']);

it('looks up icons from a registered custom collection', function () {
    $registry = app(IconRegistry::class);
    $registry->register(iconsCustomCollection());

    expect($registry->contains('custom:star'))->toBeTrue()
        ->and($registry->contains('custom:missing'))->toBeFalse();
});

it('rejects a duplicate icon collection namespace', function () {
    $registry = app(IconRegistry::class);
    $collection = iconsCustomCollection();
    $registry->register($collection);

    $registry->register($collection);
})->throws(LogicException::class, 'already registered');

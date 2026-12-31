<?php

use Etdv\Wcms\Icons\IconCollection;
use Etdv\Wcms\Icons\IconDefinition;
use Etdv\Wcms\Icons\IconRegistry;

it('refuses the icon catalog to guests', function () {
    expect($this->twillRequest('GET', 'wcms/icons')->getStatusCode())->not->toBe(200);
});

it('returns the registered Lucide catalog to a Twill admin', function () {
    $this->actingAsTwillSuperadmin();

    $response = $this->twillRequest('GET', 'wcms/icons')->assertOk();
    $icons = $response->json('icons') ?? [];
    $house = collect($icons)->firstWhere('key', 'lucide:house');

    expect(count($icons))->toBeGreaterThanOrEqual(1000)
        ->and($house)->toBeArray()
        ->and($house['collection'] ?? null)->toBe('lucide')
        ->and($house['collectionLabel'] ?? null)->toBe('Lucide')
        ->and($house['name'] ?? null)->toBe('house')
        ->and($house['searchTerms'] ?? [])->toContain('house')
        ->and((string) ($house['preview'] ?? ''))->toStartWith('<svg')
        ->and((string) $house['preview'])->toContain('aria-hidden="true"');
});

it('resolves a single saved icon key', function () {
    $this->actingAsTwillSuperadmin();

    $icon = $this->twillRequest('GET', 'wcms/icons', ['key' => 'lucide:house'])->json('icon');

    expect($icon['key'] ?? null)->toBe('lucide:house')
        ->and((string) ($icon['preview'] ?? ''))->toStartWith('<svg');
});

it('returns a null icon for unknown or malformed keys', function (string $unknownKey) {
    $this->actingAsTwillSuperadmin();

    $payload = $this->twillRequest('GET', 'wcms/icons', ['key' => $unknownKey])->json() ?? [];

    expect($payload)->toHaveKey('icon')
        ->and($payload['icon'])->toBeNull();
})->with([
    'unknown collection' => 'missing:house',
    'unknown icon' => 'lucide:not-a-real-icon',
    'markup' => '<svg onload="alert(1)">',
    'empty' => '',
]);

it('rejects a malformed icon lookup with a validation error', function () {
    $this->actingAsTwillSuperadmin();

    $this->get('/'.trim((string) config('twill.admin_app_path'), '/').'/wcms/icons?key[]=lucide:house', ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('key', responseKey: null);
});

it('builds the catalog once and serves later requests from the cache', function () {
    $this->actingAsTwillSuperadmin();
    $builds = 0;
    $this->app->make(IconRegistry::class)->register(new class($builds) implements IconCollection
    {
        public function __construct(private int &$builds) {}

        public function namespace(): string
        {
            return 'counted';
        }

        public function label(): string
        {
            return 'Counted';
        }

        public function icons(): array
        {
            $this->builds++;

            return [];
        }

        public function find(string $name): ?IconDefinition
        {
            return null;
        }
    });

    $first = $this->twillRequest('GET', 'wcms/icons')->assertOk();
    $second = $this->twillRequest('GET', 'wcms/icons')->assertOk();

    expect($builds)->toBe(1)
        ->and($second->json('icons'))->toBe($first->json('icons'));
});

it('answers a request with the current validator with not modified', function () {
    $this->actingAsTwillSuperadmin();
    $url = '/'.trim((string) config('twill.admin_app_path'), '/').'/wcms/icons';

    $first = $this->get($url, ['Accept' => 'application/json'])->assertOk();
    $etag = $first->headers->get('ETag');

    expect($etag)->not->toBeEmpty()
        ->and($first->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=3600');

    $this->get($url, ['Accept' => 'application/json', 'If-None-Match' => $etag])->assertStatus(304);
});

it('rebuilds the catalog when another collection is registered', function () {
    $this->actingAsTwillSuperadmin();
    $url = '/'.trim((string) config('twill.admin_app_path'), '/').'/wcms/icons';
    $before = $this->get($url, ['Accept' => 'application/json']);

    $this->app->make(IconRegistry::class)->register(iconsEndpointExtraCollection());
    $after = $this->get($url, ['Accept' => 'application/json', 'If-None-Match' => $before->headers->get('ETag')]);

    $after->assertOk();
    expect($after->headers->get('ETag'))->not->toBe($before->headers->get('ETag'))
        ->and(collect($after->json('icons'))->pluck('key'))->toContain('extra:star');
});

function iconsEndpointExtraCollection(): IconCollection
{
    return new class implements IconCollection
    {
        public function namespace(): string
        {
            return 'extra';
        }

        public function label(): string
        {
            return 'Extra';
        }

        public function icons(): array
        {
            return [new IconDefinition('extra:star', 'star', 'Star', 'lucide-star', ['star'])];
        }

        public function find(string $name): ?IconDefinition
        {
            return $name === 'star' ? $this->icons()[0] : null;
        }
    };
}

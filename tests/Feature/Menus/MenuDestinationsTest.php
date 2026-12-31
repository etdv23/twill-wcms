<?php

use Etdv\Wcms\Twill\Capsules\Menus\Http\Requests\MenuItemRequest;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $locale = (string) config('app.fallback_locale');
    $languages = [['value' => $locale, 'published' => true]];

    $this->locale = $locale;
    $this->items = app(MenuItemRepository::class);
    $this->menu = app(MenuRepository::class)->create([
        'slug' => 'destinations',
        'title' => [$locale => 'Destinations'],
        'languages' => $languages,
    ]);
    $this->page = app(PageRepository::class)->create([
        'published' => true,
        'title' => [$locale => 'Destination page'],
        'languages' => $languages,
    ]);

    $this->payloads = [
        'none' => [
            'destination_type' => 'none',
            'open_in_new_tab' => true,
            'browsers' => [],
        ],
        'url' => [
            'destination_type' => 'url',
            'url' => [$locale => '  /contact  '],
            'open_in_new_tab' => true,
            'browsers' => [],
        ],
        'entity' => [
            'destination_type' => 'entity',
            'open_in_new_tab' => true,
            'browsers' => ['linkables' => [[
                'id' => $this->page->getKey(),
                'endpointType' => $this->page->getMorphClass(),
            ]]],
        ],
    ];

    $this->withCommonFields = static fn (array $payload): array => $payload + [
        'label' => [$locale => 'Shared label'],
        'icon_key' => 'lucide:house',
        'languages' => $languages,
    ];

    $this->createItem = fn (string $state): MenuItem => $this->items->create(
        ['menu_id' => $this->menu->getKey()] + ($this->withCommonFields)($this->payloads[$state]),
    );

    $this->assertState = function (MenuItem $item, string $state): void {
        $item->refresh();
        $url = $item->translate($this->locale)?->url;

        $valid = match ($state) {
            'none' => $item->destination_type === DestinationType::None
                && $item->linkable_id === null && $item->linkable_type === null
                && $url === null && $item->open_in_new_tab === false,
            'url' => $item->destination_type === DestinationType::Url
                && $item->linkable_id === null && $item->linkable_type === null
                && $url === '/contact' && $item->open_in_new_tab === true,
            'entity' => $item->destination_type === DestinationType::Entity
                && (int) $item->linkable_id === (int) $this->page->getKey()
                && $item->linkable_type === $this->page->getMorphClass()
                && $url === null && $item->open_in_new_tab === true,
            default => throw new LogicException("Unknown case [{$state}]."),
        };

        expect($valid)->toBeTrue("MenuItem destination state [$state] retained stale or incorrect data.")
            ->and($item->icon_key)->toBe('lucide:house')
            ->and($item->translate($this->locale)?->label)->toBe('Shared label');
    };
});

it('switches between destination states without retaining stale data', function (string $from, string $to) {
    $item = ($this->createItem)($from);
    ($this->assertState)($item, $from);

    $this->items->update($item->getKey(), ($this->withCommonFields)($this->payloads[$to]));
    ($this->assertState)($item, $to);
})->with(['none', 'url', 'entity'])->with(['none', 'url', 'entity']);

it('rejects an invalid destination update without changes', function (string $case) {
    $item = ($this->createItem)('entity');
    $invalidPayload = match ($case) {
        'unsafe URL' => ['destination_type' => 'url', 'url' => [$this->locale => 'javascript:alert(1)'], 'browsers' => []],
        'empty URL' => ['destination_type' => 'url', 'url' => [$this->locale => ''], 'browsers' => []],
        'missing entity' => ['destination_type' => 'entity', 'browsers' => []],
        'unknown destination' => ['destination_type' => 'unknown', 'browsers' => []],
        'raw SVG icon' => $this->payloads['none'] + ['icon_key' => '<svg onload="alert(1)"></svg>'],
        default => throw new LogicException("Unknown case [{$case}]."),
    };

    expect(fn () => $this->items->update($item->getKey(), $invalidPayload + ($this->withCommonFields)([])))
        ->toThrow(ValidationException::class);

    ($this->assertState)($item, 'entity');
})->with(['unsafe URL', 'empty URL', 'missing entity', 'unknown destination', 'raw SVG icon']);

it('passes a valid MenuItem request through the request rules', function () {
    $rules = (new MenuItemRequest)->menuItemRules();

    expect(Validator::make(($this->withCommonFields)($this->payloads['url']), $rules)->fails())->toBeFalse();
});

it('rejects an invalid MenuItem request through the request rules', function (string $case) {
    $rules = (new MenuItemRequest)->menuItemRules();
    $validRequest = ($this->withCommonFields)($this->payloads['url']);

    $invalidRequest = match ($case) {
        'protocol-relative URL' => ['url' => [$this->locale => '//evil.example']] + $validRequest,
        'empty label' => ['label' => [$this->locale => '']] + $validRequest,
        'submitted menu_id' => ['menu_id' => $this->menu->getKey()] + $validRequest,
        'unknown icon' => ['icon_key' => 'unknown:icon'] + $validRequest,
        'missing entity' => ['destination_type' => 'entity', 'browsers' => []] + $validRequest,
        default => throw new LogicException("Unknown case [{$case}]."),
    };

    expect(Validator::make($invalidRequest, $rules)->passes())->toBeFalse();
})->with(['protocol-relative URL', 'empty label', 'submitted menu_id', 'unknown icon', 'missing entity']);

<?php

use Illuminate\Support\Facades\Blade;

it('renders a decorative icon with allowed attributes only', function () {
    $decorative = Blade::render(
        '<x-wcms-icon key="lucide:house" class="size-6" width="24" onclick="alert(1)" data-secret="hidden" />',
    );

    expect($decorative)
        ->toContain('<svg')
        ->toContain('class="size-6"')
        ->toContain('width="24"')
        ->toContain('aria-hidden="true"')
        ->toContain('focusable="false"')
        ->not->toContain('onclick')
        ->not->toContain('data-secret')
        ->not->toContain('<img');
});

it('renders a labelled icon as an accessible image', function () {
    $accessible = Blade::render(
        '<x-wcms-icon key="lucide:house" :label="$label" aria-hidden="true" />',
        ['label' => 'Home & "navigation"'],
    );

    expect($accessible)
        ->toContain('role="img"')
        ->toContain('aria-label="Home &amp; &quot;navigation&quot;"')
        ->not->toContain('aria-hidden');
});

it('renders nothing for unknown icon keys', function (string $key) {
    expect(trim(Blade::render('<x-wcms-icon :key="$key" />', ['key' => $key])))->toBe('');
})->with(['missing:house', '<svg onload="alert(1)">']);

<?php

use Etdv\Wcms\Twill\Templates\ContentTemplate;
use Etdv\Wcms\Twill\Templates\ContentTemplates;

it('resolves the package templates for each module', function (string $module) {
    $templates = ContentTemplates::for($module);

    expect($templates->keys())->toBe(['default', 'full-width', 'blank'])
        ->and($templates->find('default'))->toEqual(new ContentTemplate('default', 'Default', true, true, true))
        ->and($templates->find('full-width'))->toEqual(new ContentTemplate('full-width', 'Full-width', false, true, true))
        ->and($templates->find('blank'))->toEqual(new ContentTemplate('blank', 'Blank', false, false, false))
        ->and($templates->selectOptions())->toBe([
            ['value' => 'default', 'label' => 'Default'],
            ['value' => 'full-width', 'label' => 'Full-width'],
            ['value' => 'blank', 'label' => 'Blank'],
        ]);
})->with(['pages', 'posts']);

it('reads each module from its own list', function () {
    config(['twill-wcms.pages.templates.landing' => ['label' => 'Landing']]);

    expect(ContentTemplates::for('pages')->keys())->toContain('landing')
        ->and(ContentTemplates::for('posts')->keys())->not->toContain('landing');
});

it('gives a host-added template a headline label and shown, contained flags by default', function () {
    $templates = ContentTemplates::fromDefinitions(['default' => [], 'landing-page' => []]);

    expect($templates->find('landing-page'))->toEqual(new ContentTemplate('landing-page', 'Landing Page', true, true, true));
});

it('keeps default available when a host removes it', function () {
    $templates = ContentTemplates::fromDefinitions(['blank' => ['label' => 'Blank', 'header' => false]]);

    expect($templates->keys())->toBe(['default', 'blank'])
        ->and($templates->find('default')->label)->toBe('Default');
});

it('falls back to default for unknown or missing keys', function (?string $key) {
    $templates = ContentTemplates::for('pages');

    expect($templates->find($key)->key)->toBe('default')
        ->and($templates->has($key))->toBeFalse();
})->with(['unknown' => 'landing', 'missing' => null]);

it('drops malformed entries', function () {
    $templates = ContentTemplates::fromDefinitions([
        'default' => [],
        'Not A Key' => [],
        'blank' => 'Blank',
        0 => [],
        str_repeat('a', 65) => [],
        'ok' => ['label' => '  ', 'header' => 'no', 'footer' => 'maybe'],
    ]);

    expect($templates->keys())->toBe(['default', 'ok'])
        ->and($templates->find('ok'))->toEqual(new ContentTemplate('ok', 'Ok', true, false, true));
});

<?php

use Etdv\Wcms\Twill\Components\Support\EmbedSnippet;
use Etdv\Wcms\Twill\Components\Support\RichTextSanitizer;

it('rejects the same invalid iframe snippets as the rich-text input', function () {
    $snippets = json_decode(file_get_contents(__DIR__.'/../../support/invalid-iframe-snippets.json'), true, flags: JSON_THROW_ON_ERROR);

    foreach ($snippets as $snippet) {
        expect(EmbedSnippet::parse($snippet))->toBeNull("Accepted $snippet");
    }
});

it('applies the same iframe policy in standalone embeds and rich text', function (
    string $source,
    ?string $normalizedSource,
    bool $allowsSameOrigin,
) {
    $snippet = '<iframe src="'.htmlspecialchars($source).'" title="A video" width="320" height="180"></iframe>';
    $embed = EmbedSnippet::parse($snippet);
    $sanitized = app(RichTextSanitizer::class)->sanitize($snippet);
    $frame = domElement(htmlXPath($sanitized)->query('//iframe')->item(0));

    $expected = [
        'src' => $normalizedSource ?? $source,
        'title' => 'A video',
        'width' => '320',
        'height' => '180',
        'loading' => 'lazy',
        'referrerpolicy' => 'strict-origin-when-cross-origin',
        'allowfullscreen' => '',
        'style' => 'max-width: 100%; border: 0; display: inline-block;',
        'sandbox' => 'allow-scripts allow-presentation'.($allowsSameOrigin ? ' allow-same-origin' : ''),
    ];
    expect($embed?->frame)->toEqual($expected)->and($frame)->not->toBeNull();
    foreach ($expected as $name => $value) {
        expect($frame->hasAttribute($name))->toBeTrue()
            ->and($frame->getAttribute($name))->toBe($value);
    }
})->with([
    'internationalized host' => ['https://münchen.example/video', 'https://xn--mnchen-3ya.example/video', false],
    'default HTTPS port' => ['HTTPS://WWW.YouTube.com:443/embed/testVideo01', 'https://www.youtube.com/embed/testVideo01', true],
    'query string' => ['https://www.youtube.com/embed/testVideo01?controls=0&rel=0', null, true],
]);

it('reconstructs approved provider snippets and disables them when approval is removed', function () {
    $url = 'https://widget.example/embed.js';
    $code = '<div data-widget="card-12"></div><script src="'.$url.'" async></script>';
    expect(EmbedSnippet::parse($code))->toBeNull();

    config(['twill-wcms.embed.script_providers' => [
        $url => [
            'title' => 'Widget',
            'companion' => ['tag' => 'div', 'attributes' => ['data-widget' => '/card-\d+/']],
            'resources' => ['img-src' => ['https://images.widget.example']],
        ],
    ]]);

    $embed = EmbedSnippet::parse($code);
    expect($embed?->frame['sandbox'])->toBe('allow-scripts')
        ->and($embed?->frame['srcdoc'])->toContain('default-src', 'img-src https://images.widget.example', $url)
        ->and(EmbedSnippet::parse($embed?->code)?->frame)->toBe($embed?->frame)
        ->and(EmbedSnippet::parse(str_replace(' async', ' type="text/javascript"', $code))?->frame)->toBe($embed?->frame)
        ->and(EmbedSnippet::parse(str_replace('card-12', 'unsupported', $code)))->toBeNull()
        ->and(EmbedSnippet::parse(str_replace(' async', ' type="module"', $code)))->toBeNull()
        ->and(EmbedSnippet::parse(str_replace('</script>', 'inline</script>', $code)))->toBeNull()
        ->and(EmbedSnippet::parse($code.'<div></div>'))->toBeNull();

    config(['twill-wcms.embed.script_providers' => []]);
    expect(EmbedSnippet::parse($embed?->code))->toBeNull();
});

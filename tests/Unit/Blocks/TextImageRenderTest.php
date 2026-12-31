<?php

function blocksTextImageRenderImage(string $content): ?DOMElement
{
    $block = new class($content)
    {
        public function __construct(private readonly string $content) {}

        public function translatedWysiwyg(string $name): string
        {
            if ($name !== 'richtext_text') {
                throw new RuntimeException('Unexpected block input');
            }

            return $this->content;
        }
    };

    $document = new DOMDocument;
    $document->loadHTML(view('twill-wcms::site.blocks.richtext', ['block' => $block, 'centering' => ''])->render());

    $image = (new DOMXPath($document))->query('//div[contains(@class, "block-text")]//img')->item(0);

    return $image instanceof DOMElement ? $image : null;
}

it('keeps a legacy image source and alternative text unchanged', function () {
    $image = blocksTextImageRenderImage('<img src="/legacy.jpg" alt="Legacy">');

    expect($image)->not->toBeNull()
        ->and($image->getAttribute('src'))->toBe('/legacy.jpg')
        ->and($image->getAttribute('alt'))->toBe('Legacy');
});

it('keeps an aligned image wrapper and width constraint', function (string $alignment) {
    $image = blocksTextImageRenderImage('<div data-wcms-image="" style="text-align: '.$alignment.'"><img src="/large.jpg" alt="Wide" style="max-width: 100%; height: auto"></div>');

    expect($image)->not->toBeNull()
        ->and($image->getAttribute('src'))->toBe('/large.jpg')
        ->and($image->getAttribute('alt'))->toBe('Wide')
        ->and($image->getAttribute('style'))->toContain('max-width: 100%');

    $wrapper = domElement($image->parentNode);

    expect($wrapper->tagName)->toBe('div')
        ->and($wrapper->hasAttribute('data-wcms-image'))->toBeTrue()
        ->and($wrapper->getAttribute('data-wcms-image'))->toBe('')
        ->and($wrapper->getAttribute('style'))->toBe('text-align: '.$alignment);
})->with(['left', 'center', 'right']);

it('keeps public image dimensions and alignment', function (string $style, ?string $width, ?string $height) {
    $image = blocksTextImageRenderImage('<div data-wcms-image="" style="text-align: right"><img src="/sized.jpg" alt="Sized" style="'.$style.'"></div>');

    expect($image)->not->toBeNull()
        ->and($image->getAttribute('src'))->toBe('/sized.jpg')
        ->and($image->getAttribute('alt'))->toBe('Sized')
        ->and($image->getAttribute('style'))->toBe($style)
        ->and(domElement($image->parentNode)?->getAttribute('style'))->toBe('text-align: right')
        ->and(str_contains($image->getAttribute('style'), 'width: 320px'))->toBe($width !== null)
        ->and(str_contains($image->getAttribute('style'), 'height: 120px'))->toBe($height !== null);
})->with([
    'auto' => ['max-width: 100%; height: auto', null, null],
    'width' => ['max-width: 100%; height: auto; width: 320px', '320px', null],
    'height' => ['max-width: 100%; height: 120px', null, '120px'],
    'width and height' => ['max-width: 100%; height: 120px; width: 320px', '320px', '120px'],
]);

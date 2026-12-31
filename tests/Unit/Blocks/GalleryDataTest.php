<?php

use Etdv\Wcms\Twill\Components\Support\GalleryData;

/**
 * @return list<array<string, mixed>>
 */
function blocksGalleryDataImages(int $count): array
{
    return array_map(fn (int $number): array => [
        'src' => "/img/$number.jpg",
        'full' => "/img/$number-full.jpg",
        'alt' => "Image $number",
        'caption' => '',
        'width' => 1200,
        'height' => 800,
    ], $count > 0 ? range(1, $count) : []);
}

it('defaults to a grid with both carousel controls on', function () {
    $data = GalleryData::prepare([], blocksGalleryDataImages(3));

    expect($data['presentation'])->toBe('grid')
        ->and($data['showControls'])->toBeTrue()
        ->and($data['showIndicators'])->toBeTrue()
        ->and($data['title'])->toBeNull()
        ->and($data['description'])->toBeNull()
        ->and($data['anchor'])->toBeNull()
        ->and($data['classes'])->toBe('wcms-block twill-block-gallery pt-0 pr-0 pb-0 pl-0 mx-auto');
});

it('falls back to a grid for an unknown presentation', function (mixed $presentation, string $expected) {
    expect(GalleryData::prepare(['presentation' => $presentation])['presentation'])->toBe($expected);
})->with([
    'carousel' => ['carousel', 'carousel'],
    'grid' => ['grid', 'grid'],
    'unknown' => ['slideshow', 'grid'],
    'non-string' => [['carousel'], 'grid'],
    'missing' => [null, 'grid'],
]);

it('turns a carousel control off only for false-like values', function (mixed $value, bool $expected) {
    $data = GalleryData::prepare(['showControls' => $value, 'showIndicators' => $value], blocksGalleryDataImages(2));

    expect($data['showControls'])->toBe($expected)
        ->and($data['showIndicators'])->toBe($expected);
})->with([
    'true' => [true, true],
    'missing' => [null, true],
    'one' => [1, true],
    'false' => [false, false],
    'zero' => [0, false],
    'zero string' => ['0', false],
]);

it('hides carousel controls when fewer than two images are present', function (int $count) {
    $data = GalleryData::prepare(['showControls' => true, 'showIndicators' => true], blocksGalleryDataImages($count));

    expect($data['showControls'])->toBeFalse()
        ->and($data['showIndicators'])->toBeFalse();
})->with([0, 1]);

it('keeps at most the first 20 images in saved order', function () {
    $images = GalleryData::prepare([], blocksGalleryDataImages(21))['images'];

    expect($images)->toHaveCount(20)
        ->and($images[0]['alt'])->toBe('Image 1')
        ->and($images[19]['alt'])->toBe('Image 20');
});

it('normalizes each image', function () {
    $images = GalleryData::prepare([], [
        ['src' => '/a.jpg', 'full' => '', 'alt' => null, 'caption' => '  Lake  ', 'width' => '0', 'height' => 'tall'],
        ['src' => '', 'full' => '/skipped.jpg'],
        ['src' => '/b.jpg', 'full' => '/b-full.jpg', 'alt' => 'B', 'caption' => '   ', 'width' => 640, 'height' => '480'],
    ])['images'];

    expect($images)->toBe([
        ['src' => '/a.jpg', 'full' => '/a.jpg', 'alt' => '', 'caption' => 'Lake', 'width' => null, 'height' => null],
        ['src' => '/b.jpg', 'full' => '/b-full.jpg', 'alt' => 'B', 'caption' => null, 'width' => 640, 'height' => 480],
    ]);
});

it('keeps a title with text and drops a blank one', function (mixed $title, ?string $expected) {
    expect(GalleryData::prepare(['title' => $title])['title'])->toBe($expected);
})->with([
    'text' => ['  Our team  ', 'Our team'],
    'zero' => ['0', '0'],
    'whitespace' => ["  \n", null],
    'non-string' => [['Team'], null],
]);

it('keeps a description with readable text and drops a markup-only one', function (mixed $description, ?string $expected) {
    expect(GalleryData::prepare(['description' => $description])['description'])->toBe($expected);
})->with([
    'formatted' => ['<p>Meet <strong>us</strong></p>', '<p>Meet <strong>us</strong></p>'],
    'empty paragraph' => ['<p></p>', null],
    'non-breaking space' => ['<p>&nbsp;</p>', null],
    'whitespace' => ['   ', null],
    'non-string' => [false, null],
]);

it('applies valid spacing, anchor and classes and drops unsafe ones', function () {
    $data = GalleryData::prepare([
        'anchor' => 'photo gallery',
        'classes' => 'team <script> gallery-wide',
        'padding' => ['top' => 'pt-4', 'right' => 'pl-2', 'bottom' => 'pb-6', 'left' => 'pl-8'],
        'margin' => ['top' => 'mt-2', 'right' => 'mr-4', 'bottom' => 'mb-8', 'left' => 'ml-12'],
    ]);

    expect($data['anchor'])->toBeNull()
        ->and($data['classes'])->toBe('wcms-block twill-block-gallery pt-4 pr-0 pb-6 pl-8 mt-2 mr-4 mb-8 ml-12 team gallery-wide')
        ->and(GalleryData::prepare(['anchor' => 'photos'])['anchor'])->toBe('photos')
        ->and(GalleryData::prepare(['anchor' => 42])['anchor'])->toBeNull();
});

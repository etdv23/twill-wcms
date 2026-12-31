<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Components\Blocks\Gallery;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\GalleryData;

/**
 * @return list<array<string, mixed>>
 */
function blocksGalleryRenderImages(int $count): array
{
    return array_map(fn (int $number): array => [
        'src' => "/img/$number.jpg",
        'full' => "/img/$number-full.jpg",
        'alt' => "Image $number",
        'caption' => $number === 1 ? 'First caption' : '',
        'width' => 1200,
        'height' => 800,
    ], $count > 0 ? range(1, $count) : []);
}

/**
 * @param  array<string, mixed>  $values
 */
function blocksGalleryRenderHtml(array $values, int $images = 3, string $instanceId = 'gallery-7'): string
{
    return view('twill-wcms::site.blocks.gallery', [
        ...GalleryData::prepare($values, blocksGalleryRenderImages($images)),
        'instanceId' => $instanceId,
    ])->render();
}

/**
 * @return list<string>
 */
function blocksGalleryRenderAttributes(DOMXPath $xpath, string $query, string $attribute): array
{
    $values = [];
    foreach ($xpath->query($query) ?: [] as $node) {
        $values[] = domElement($node)?->getAttribute($attribute) ?? '';
    }

    return $values;
}

describe('grid', function () {
    it('renders every image in saved order inside one grid with lightbox attributes', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['presentation' => 'grid'], 5));

        expect($xpath->query('//ul')->length)->toBe(1)
            ->and(blocksGalleryRenderAttributes($xpath, '//ul/li//img', 'alt'))->toBe(['Image 1', 'Image 2', 'Image 3', 'Image 4', 'Image 5'])
            ->and(blocksGalleryRenderAttributes($xpath, '//ul/li//img', 'data-lightbox'))
            ->toBe(['/img/1-full.jpg', '/img/2-full.jpg', '/img/3-full.jpg', '/img/4-full.jpg', '/img/5-full.jpg'])
            ->and(blocksGalleryRenderAttributes($xpath, '//ul/li//img', 'loading'))->each->toBe('lazy')
            ->and($xpath->query('//*[@data-twe-carousel-init] | //button')->length)->toBe(0);
    });

    it('wraps only captioned images in a figure', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml([], 2));

        expect($xpath->query('//li/figure/img')->length)->toBe(1)
            ->and(trim($xpath->query('//li/figure/figcaption')->item(0)->textContent ?? ''))->toBe('First caption')
            ->and($xpath->query('//li/img')->length)->toBe(1);
    });
});

describe('wrapper and heading', function () {
    it('puts the anchor, classes and lightbox group on the wrapper', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml([
            'anchor' => 'photos',
            'classes' => 'team gallery-wide',
            'padding' => ['top' => 'pt-4'],
        ]));
        $wrapper = domElement($xpath->query('/body/div')->item(0));

        expect($wrapper?->getAttribute('id'))->toBe('photos')
            ->and($wrapper?->getAttribute('class'))->toBe('wcms-block twill-block-gallery pt-4 pr-0 pb-0 pl-0 mx-auto team gallery-wide')
            ->and($wrapper?->getAttribute('data-lightbox-group'))->toBe('gallery-7');
    });

    it('escapes the title and keeps the description formatting', function () {
        $html = blocksGalleryRenderHtml(['title' => '<Team> & friends', 'description' => '<p>Meet <strong>us</strong></p>']);
        $xpath = htmlXPath($html);

        expect($html)->toContain('&lt;Team&gt; &amp; friends')
            ->and($xpath->query('//h2')->item(0)?->textContent)->toBe('<Team> & friends')
            ->and($xpath->query('//div[contains(@class, "prose")]/p/strong')->length)->toBe(1);
    });

    it('omits blank headings and markup-only descriptions', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['title' => '  ', 'description' => '<p></p>']));

        expect($xpath->query('//h2 | //div[contains(@class, "prose")]')->length)->toBe(0);
    });

    it('renders only the wrapper and title without images', function (string $presentation) {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['title' => 'Empty', 'presentation' => $presentation], 0));

        expect($xpath->query('//h2')->length)->toBe(1)
            ->and($xpath->query('//img | //ul | //*[@data-twe-carousel-init]')->length)->toBe(0);
    })->with(['grid', 'carousel']);
});

describe('carousel', function () {
    it('renders slides, controls and indicators without autoplay', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['presentation' => 'carousel'], 3));
        $root = domElement($xpath->query('//*[@data-twe-carousel-init]')->item(0));
        $slides = $xpath->query('//*[@data-twe-carousel-item]');
        $indicators = $xpath->query('//*[@data-twe-carousel-indicators]/button');

        expect($root?->getAttribute('id'))->toBe('gallery-7')
            ->and($root?->hasAttribute('data-twe-ride'))->toBeFalse()
            ->and($slides->length)->toBe(3)
            ->and(domElement($slides->item(0))?->hasAttribute('data-twe-carousel-active'))->toBeTrue()
            ->and(domElement($slides->item(0))?->getAttribute('class'))->not->toContain('hidden')
            ->and(domElement($slides->item(1))?->getAttribute('class'))->toContain('hidden')
            ->and($indicators->length)->toBe(3)
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-indicators]/button', 'aria-label'))->toBe(['Slide 1', 'Slide 2', 'Slide 3'])
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-indicators]/button', 'data-twe-target'))->each->toBe('#gallery-7')
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-indicators]/button', 'aria-current'))->toBe(['true', '', ''])
            ->and(blocksGalleryRenderAttributes($xpath, '//button[@data-twe-slide]', 'data-twe-slide'))->toBe(['prev', 'next'])
            ->and(array_map('trim', array_map(
                fn ($node) => $node->textContent,
                iterator_to_array($xpath->query('//button[@data-twe-slide]/span[2]') ?: []),
            )))->toBe(['Previous', 'Next']);
    });

    it('fits every slide image inside one fixed-ratio frame', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['presentation' => 'carousel'], 3));
        $frame = domElement($xpath->query('//*[@data-twe-carousel-item]/..')->item(0));

        expect(explode(' ', $frame?->getAttribute('class') ?? ''))->toContain('aspect-video', 'overflow-hidden')
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-item]', 'class'))
            ->each->toContain('h-full')
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-item]//img', 'class'))
            ->each->toContain('h-full w-full object-contain');
    });

    it('sets the indicators on a dark pill so they stay visible on the neutral frame', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['presentation' => 'carousel'], 3));
        $indicators = domElement($xpath->query('//*[@data-twe-carousel-indicators]')->item(0));

        expect(explode(' ', $indicators?->getAttribute('class') ?? ''))->toContain('rounded-full', 'bg-black/50', '-translate-x-1/2')
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-indicators]/button', 'class'))
            ->each->toContain('bg-white');
    });

    it('shows the arrows as small dark circles at each edge', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['presentation' => 'carousel'], 3));
        $classes = array_map(
            fn (string $class): array => explode(' ', $class),
            blocksGalleryRenderAttributes($xpath, '//button[@data-twe-slide]', 'class'),
        );

        expect($classes)->toHaveCount(2)
            ->each->toContain('rounded-full', 'bg-black/50', 'h-10', 'w-10', 'top-1/2', '-translate-y-1/2', 'focus-visible:ring-2')
            ->and($classes[0])->toContain('left-4')
            ->and($classes[1])->toContain('right-4');
    });

    it('puts a lightbox URL on every slide image', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml(['presentation' => 'carousel'], 3));

        expect(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-item]//img', 'data-lightbox'))
            ->toBe(['/img/1-full.jpg', '/img/2-full.jpg', '/img/3-full.jpg']);
    });

    it('follows the control and indicator settings', function (mixed $controls, mixed $indicators, int $arrows, int $dots) {
        $xpath = htmlXPath(blocksGalleryRenderHtml([
            'presentation' => 'carousel',
            'showControls' => $controls,
            'showIndicators' => $indicators,
        ]));

        expect($xpath->query('//button[@data-twe-slide]')->length)->toBe($arrows)
            ->and($xpath->query('//*[@data-twe-carousel-indicators]/button')->length)->toBe($dots);
    })->with([
        'arrows off, indicators on' => [false, true, 0, 3],
        'arrows on, indicators off' => [true, false, 2, 0],
        'both off' => [false, false, 0, 0],
        'missing values' => [null, null, 2, 3],
    ]);

    it('emits neither arrows nor indicators for a single image', function () {
        $xpath = htmlXPath(blocksGalleryRenderHtml([
            'presentation' => 'carousel',
            'showControls' => true,
            'showIndicators' => true,
        ], 1));

        expect($xpath->query('//img')->length)->toBe(1)
            ->and($xpath->query('//button | //*[@data-twe-carousel-indicators]')->length)->toBe(0);
    });
});

describe('identifiers', function () {
    beforeEach(function () {
        $this->renderBlock = function (Block $block): string {
            $gallery = new Gallery;
            $gallery->block = $block;
            $block->setRelation('medias', collect());

            return $gallery->render()->render();
        };
    });

    it('renders the same saved gallery identically every time', function () {
        $block = new Block(['editor_name' => 'default', 'position' => 1, 'content' => ['gallery_presentation' => 'carousel']]);
        $block->id = 15;

        $first = ($this->renderBlock)($block);

        expect(($this->renderBlock)($block))->toBe($first)
            ->and($first)->toContain('data-lightbox-group="gallery-15"');
    });

    it('gives two galleries on one page distinct identifiers and groups', function () {
        $content = ['gallery_presentation' => 'carousel'];
        $first = BlockPresentation::instanceId(new Block(['editor_name' => 'default', 'position' => 1, 'content' => $content]), 'gallery');
        $second = BlockPresentation::instanceId(new Block(['editor_name' => 'default', 'position' => 2, 'content' => $content]), 'gallery');

        $values = ['presentation' => 'carousel'];
        $page = blocksGalleryRenderHtml($values, 3, $first).blocksGalleryRenderHtml($values, 3, $second);
        $xpath = htmlXPath($page);
        $ids = blocksGalleryRenderAttributes($xpath, '//*[@id]', 'id');

        expect($first)->not->toBe($second)
            ->and($ids)->toHaveCount(2)
            ->and($ids)->toBe(array_values(array_unique($ids)))
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-lightbox-group]', 'data-lightbox-group'))->toBe([$first, $second])
            ->and(blocksGalleryRenderAttributes($xpath, '//*[@data-twe-carousel-init]', 'id'))->toBe([$first, $second]);
    });
});

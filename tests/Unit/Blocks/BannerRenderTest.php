<?php

use Etdv\Wcms\Twill\Components\Support\BannerData;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;

function blocksBannerRenderHeroData(): array
{
    return BannerData::prepare(
        values: [
            'locale' => 'en',
            'surtitle' => ' Featured ',
            'title' => 'Welcome',
            'subtitle' => 'Build something',
            'description' => '<p>Formatted <strong>copy</strong></p>',
            'preset' => 'hero',
            'alignment' => 'center',
            'imagePosition' => 'left',
            'backgroundMode' => 'gradient',
            'theme' => 'light',
            'gradientDirection' => 'left-right',
            'padding' => ['top' => 'pt-12', 'right' => 8, 'bottom' => 'pb-6', 'left' => '4'],
            'margin' => ['top' => 'mt-2', 'right' => 4, 'bottom' => 'mb-8', 'left' => '12'],
            'anchor' => 'welcome:hero',
            'additionalClasses' => 'campaign special invalid:utility <bad>',
            'heading' => 'h1',
            'border' => ['style' => 'dashed', 'width' => '2', 'radius' => 'lg', 'color' => '#1e40af'],
        ],
        buttonItems: [[
            'label' => ['en' => 'Start'],
            'url' => ['en' => '/start'],
            'style' => 'primary',
        ]],
        gradientItems: [['color' => '#112233'], ['color' => '#445566']],
        sideImage: ['source' => '/storage/hero.jpg', 'alt' => 'A hero'],
        backgroundImage: '/storage/background.jpg',
    );
}

function blocksBannerRenderFallbackData(): array
{
    return BannerData::prepare(
        values: [
            'locale' => 'en',
            'title' => ['malformed'],
            'description' => '<p> </p>',
            'preset' => 'massive',
            'alignment' => 'justify',
            'imagePosition' => 'middle',
            'backgroundMode' => 'solid',
            'backgroundColor' => 'red; display:none',
            'theme' => 'automatic',
            'gradientDirection' => 'radial',
            'padding' => ['top' => '10', 'right' => -1, 'bottom' => null, 'left' => 'full'],
            'margin' => ['top' => 'pt-4', 'right' => 'ml-4', 'bottom' => null, 'left' => 'full'],
            'anchor' => 'bad anchor" onclick="alert(1)',
            'additionalClasses' => ['malformed'],
            'heading' => 'script',
            'border' => ['style' => 'groove', 'width' => '3', 'radius' => 'full', 'color' => '#123;bad'],
        ],
        buttonItems: [['label' => ['en' => 'Unsafe'], 'url' => ['en' => 'javascript:alert(1)']]],
        gradientItems: [['color' => '#000000']],
        sideImage: ['source' => "bad\nsource", 'alt' => 'Bad'],
        backgroundImage: "bad\nbackground",
    );
}

function blocksBannerRenderBackgroundImageData(): array
{
    return BannerData::prepare(
        values: ['backgroundMode' => 'image'],
        backgroundImage: '/storage/image with "quote".jpg',
    );
}

it('presents a shared gradient background', function () {
    expect(BlockPresentation::background(
        mode: 'gradient',
        color: null,
        theme: 'light',
        gradientDirection: 'left-right',
        gradientItems: [['color' => '#112233'], ['color' => '#445566']],
    ))->toBe([
        'mode' => 'gradient',
        'theme' => 'light',
        'style' => 'background-image: linear-gradient(to right, #112233 0%, #445566 100%)',
        'hasBackground' => true,
        'hasBackgroundImage' => false,
    ]);
});

it('falls back for a malformed shared background', function () {
    expect(BlockPresentation::background(
        mode: 'image',
        color: '#123456',
        theme: 'automatic',
        gradientDirection: 'radial',
        gradientItems: [['color' => '#112233']],
        image: "unsafe\nimage",
    ))->toBe([
        'mode' => 'none',
        'theme' => 'dark',
        'style' => null,
        'hasBackground' => false,
        'hasBackgroundImage' => false,
    ]);
});

it('prepares a complete hero Banner', function () {
    $data = blocksBannerRenderHeroData();

    foreach ([
        'shouldRender' => true,
        'surtitle' => 'Featured',
        'preset' => 'hero',
        'alignment' => 'center',
        'imagePosition' => 'left',
        'heading' => 'h1',
        'anchor' => 'welcome:hero',
        'theme' => 'light',
        'backgroundMode' => 'gradient',
        'backgroundStyle' => 'background-image: linear-gradient(to right, #112233 0%, #445566 100%)',
        'sectionStyle' => 'border-color: #1E40AF',
    ] as $key => $expected) {
        expect($data[$key])->toBe($expected, "Prepared Banner value $key is incorrect");
    }

    expect($data['sectionClasses'])
        ->toContain('text-white', 'pt-12', 'pr-8', 'pb-6', 'pl-4', 'mt-2', 'mr-4', 'mb-8', 'ml-12', 'border-dashed', 'border-2', 'rounded-lg', 'campaign', 'special')
        ->not->toContain('invalid:utility')
        ->not->toContain('<bad>');

    expect($data['sideImage'])->toBe(['source' => '/storage/hero.jpg', 'alt' => 'A hero'])
        ->and($data['imageClasses'])->toContain('md:order-first')
        ->and($data['contentClasses'])->toContain('md:order-last')
        ->and($data['buttons'])->toHaveCount(1)
        ->and($data['buttons'][0]['classes'])->toContain('bg-wcms-button-light');
});

it('falls back for malformed Banner values', function () {
    $fallback = blocksBannerRenderFallbackData();

    foreach ([
        'shouldRender' => false,
        'preset' => 'banner',
        'alignment' => 'left',
        'imagePosition' => 'right',
        'heading' => 'h2',
        'anchor' => null,
        'theme' => 'dark',
        'backgroundMode' => 'none',
        'backgroundStyle' => null,
        'sectionStyle' => null,
        'sideImage' => null,
    ] as $key => $expected) {
        expect($fallback[$key])->toBe($expected, "Malformed Banner fallback $key is incorrect");
    }

    expect($fallback['sectionClasses'])
        ->toContain('mx-auto', 'pt-0', 'pr-0', 'pb-0', 'pl-0', 'text-slate-900', 'rounded-none');
});

it('prepares a safely quoted background image', function () {
    $backgroundImage = blocksBannerRenderBackgroundImageData();

    expect($backgroundImage['shouldRender'])->toBeTrue()
        ->and($backgroundImage['hasBackgroundImage'])->toBeTrue()
        ->and($backgroundImage['backgroundStyle'])->toBe('background-image: url("/storage/image with \\"quote\\".jpg")');
});

it('renders hero Banner markup', function () {
    $data = blocksBannerRenderHeroData();
    $rendered = view('twill-wcms::site.blocks.banner', $data)->render();
    $document = new DOMDocument;
    // libxml's HTML4 parser reports `<section>` as an invalid tag; the element is still parsed.
    $document->loadHTML($rendered, LIBXML_NOERROR);
    $xpath = new DOMXPath($document);
    $section = domElement($xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " wcms-banner ")]')->item(0));
    $heading = $xpath->query('//section//h1')->item(0);
    $image = domElement($xpath->query('//section//img')->item(0));
    $background = domElement($xpath->query('//section/div[@aria-hidden="true"]')->item(0));

    expect($section)->not->toBeNull()
        ->and($section->getAttribute('id'))->toBe('welcome:hero')
        ->and($section->getAttribute('class'))->toContain('min-h-96', 'border-dashed')
        ->and($section->getAttribute('style'))->toBe('border-color: #1E40AF')
        ->and($heading)->not->toBeNull()
        ->and($heading->textContent)->toBe('Welcome')
        ->and($image)->not->toBeNull()
        ->and($image->getAttribute('src'))->toBe('/storage/hero.jpg')
        ->and($image->getAttribute('alt'))->toBe('A hero')
        ->and($image->getAttribute('class'))->toContain('md:order-first')
        ->and($background)->not->toBeNull()
        ->and($background->getAttribute('style'))->toBe($data['backgroundStyle'])
        ->and($rendered)->toContain('<strong>copy</strong>', 'wcms-button-group');
});

it('renders escaped plain text, heading level, theme and solid background', function () {
    $plainMarkup = view('twill-wcms::site.blocks.banner', BannerData::prepare(values: [
        'locale' => 'en',
        'title' => '<script>alert(1)</script>',
        'subtitle' => 'Plain & safe',
        'heading' => 'h3',
        'theme' => 'dark',
        'backgroundMode' => 'solid',
        'backgroundColor' => '#ABCDEF',
    ]))->render();

    expect($plainMarkup)
        ->toContain('<h3', '&lt;script&gt;alert(1)&lt;/script&gt;', 'text-slate-900', 'background-color: #ABCDEF')
        ->not->toContain('<script>');
});

it('renders a compact Banner with a right image', function () {
    $rightMarkup = view('twill-wcms::site.blocks.banner', BannerData::prepare(
        values: ['title' => 'Right image', 'imagePosition' => 'right', 'preset' => 'banner'],
        sideImage: ['source' => '/right.jpg', 'alt' => 'Right'],
    ))->render();

    expect($rightMarkup)
        ->toContain('md:order-last', 'md:text-3xl', '<h2')
        ->not->toContain('min-h-96');
});

it('renders a decorative background image', function () {
    $imageBackgroundMarkup = view('twill-wcms::site.blocks.banner', blocksBannerRenderBackgroundImageData())->render();

    expect(substr_count($imageBackgroundMarkup, 'aria-hidden="true"'))->toBe(2)
        ->and($imageBackgroundMarkup)->not->toContain('<img')
        ->and($imageBackgroundMarkup)->toContain('bg-black/30');
});

it('emits no markup for an entirely empty Banner', function () {
    expect(view('twill-wcms::site.blocks.banner', blocksBannerRenderFallbackData())->render())->toBe('');
});

it('does not render an empty Banner because of border settings', function () {
    $borderOnly = BannerData::prepare(values: [
        'border' => ['style' => 'solid', 'width' => '4', 'radius' => 'xl', 'color' => '#123456'],
    ]);

    expect($borderOnly['shouldRender'])->toBeFalse()
        ->and(view('twill-wcms::site.blocks.banner', $borderOnly)->render())->toBe('');
});

it('emits no image region for a Banner without side media', function () {
    $withoutImage = BannerData::prepare(values: ['title' => 'No image', 'imagePosition' => 'left']);

    expect(view('twill-wcms::site.blocks.banner', $withoutImage)->render())->not->toContain('<img')
        ->and($withoutImage['layoutClasses'])->not->toContain('grid');
});

it('ships the Banner utilities in the compiled CSS', function () {
    $packageRoot = dirname(__DIR__, 3);
    $manifest = json_decode(file_get_contents($packageRoot.'/dist/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    $compiledCss = file_get_contents($packageRoot.'/dist/'.$manifest['resources/css/tw.css']['file']);

    expect($compiledCss)->toContain(
        '.flex-wrap',
        '.min-h-96',
        '.md\\:grid-cols-2',
        '.md\\:order-first',
        '.md\\:order-last',
        '.focus-visible\\:outline-2',
        '.bg-wcms-button-dark',
        '.hover\\:bg-wcms-button-dark-hover',
        '--color-wcms-button-dark',
        '.-z-20',
        '.bg-cover',
        '.pt-12',
    );
});

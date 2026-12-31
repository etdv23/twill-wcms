<?php

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Components\Blocks\Image;

function blocksImageFormViewData(): array
{
    $image = new Image;
    $image->block = new Block(['content' => [
        'image_width' => '320',
        'image_height' => '180',
        'image_padding_top' => '2',
        'image_padding_right' => 'pr-4',
        'image_padding_bottom' => 'mb-4',
        'image_padding_left' => 8,
        'image_margin_top' => 'mt-12',
        'image_margin_right' => 'pt-4',
        'image_margin_bottom' => '6',
        'image_margin_left' => null,
    ]]);
    $image->block->setRelation('medias', collect());

    return $image->render()->getData();
}

it('discovers the Image component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'image');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(Image::class);
});

it('loads the Image media crops into the block crop registry', function () {
    $cropConfigs = TwillBlocks::getAllCropConfigs();

    expect($cropConfigs['image_media']['default'][0]['name'] ?? null)->toBe('default')
        ->and($cropConfigs['image_media']['mobile'][0]['name'] ?? null)->toBe('mobile')
        ->and($cropConfigs['image_media']['flexible'][0]['name'] ?? null)->toBe('free')
        ->and(TwillBlocks::getAllCropConfigs(true))->toHaveKey('block_image_media');
});

describe('Image form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'image')->first()->renderForm()->render();
    });

    it('binds the Image content fields and media picker', function () {
        expect($this->form)->toContain(
            "fieldName('image_media')",
            "fieldName('image_caption')",
            "fieldName('image_width')",
            "fieldName('image_height')",
            'a17-mediafield',
        );
    });

    it('translates the caption as rich text', function () {
        preg_match_all('/<a17-locale\b[^>]*>/s', $this->form, $locales);

        expect(array_filter(
            $locales[0],
            fn ($tag) => str_contains($tag, "fieldName('image_caption')") && str_contains($tag, 'type="a17-wysiwyg-tiptap"'),
        ))->not->toBeEmpty();
    });

    it('offers optional shared positive integer dimensions without a default', function (string $name) {
        preg_match_all('/<a17-textfield\b[^>]*>/s', $this->form, $fields);
        $matching = array_values(array_filter($fields[0], fn ($tag) => str_contains($tag, "fieldName('$name')")));

        expect($matching)->toHaveCount(1)
            ->and($matching[0])->toContain('type="number"', ':min="1"', 'step="1"')
            ->not->toContain('initial-value')
            ->not->toContain(':required="true"');
    })->with(['image_width', 'image_height']);

    it('does not offer position controls', function () {
        expect($this->form)
            ->not->toContain("fieldName('position')")
            ->not->toContain('Float left')
            ->not->toContain('Float right');
    });

    it('places fields in the layout and spacing tabs', function (string $slot, array $names) {
        expect(preg_match('/<template slot="'.$slot.'">(.*?)<\/template>/s', $this->form, $section))->toBe(1);

        foreach ($names as $name) {
            expect($section[1])->toContain("fieldName('$name')");
        }
    })->with([
        'layout' => ['layout', ['image_width', 'image_height']],
        'spacing' => ['spacing', [
            'image_padding_top',
            'image_padding_right',
            'image_padding_bottom',
            'image_padding_left',
            'image_margin_top',
            'image_margin_right',
            'image_margin_bottom',
            'image_margin_left',
        ]],
    ]);

    it('places content before collapsible tabbed settings', function () {
        expect($this->form)->toContain('<details>', '<a17-tabs', '<summary>Block settings</summary>')
            ->and(strpos($this->form, "fieldName('image_caption')"))->toBeLessThan(strpos($this->form, '<details>'));
    });

    it('offers one shared spacing selector per side with its default', function (string $family, string $side, string $utility) {
        preg_match_all('/<a17-vselect\b[^>]*>/s', $this->form, $selects);
        $matching = array_values(array_filter($selects[0], fn ($tag) => str_contains($tag, "fieldName('image_{$family}_{$side}')")));

        expect($matching)->toHaveCount(1);

        preg_match('/:options=\'([^\']*)\'/s', $matching[0], $options);
        $values = array_column(json_decode(html_entity_decode($options[1] ?? ''), true, flags: JSON_THROW_ON_ERROR), 'value');

        $scale = array_map(fn ($size) => "$utility-$size", ['0', '2', '4', '6', '8', '12']);
        [$default, $label] = $family === 'margin' ? ['auto', 'Auto'] : [$utility.'-0', '0'];

        expect($values)->toBe($family === 'margin' ? ['auto', ...$scale] : $scale)
            ->and($matching[0])->toContain(':selected="{&quot;value&quot;:&quot;'.$default.'&quot;,&quot;label&quot;:&quot;'.$label.'&quot;}"');
    })->with([
        ['padding', 'top', 'pt'],
        ['padding', 'right', 'pr'],
        ['padding', 'bottom', 'pb'],
        ['padding', 'left', 'pl'],
        ['margin', 'top', 'mt'],
        ['margin', 'right', 'mr'],
        ['margin', 'bottom', 'mb'],
        ['margin', 'left', 'ml'],
    ]);

    it('renders one shared spacing settings group', function () {
        expect(substr_count($this->form, '<div class="wcms-spacing-settings">'))->toBe(1);
    });
});

it('prepares Image spacing, dimensions and centering', function () {
    $data = blocksImageFormViewData();

    expect($data['wrapperClasses'])->toContain('pt-2', 'pr-4', 'pb-0', 'pl-8', 'mx-auto', 'mt-12', 'mb-6')
        ->not->toContain('mr-0')
        ->not->toContain('ml-0')
        ->and($data['imageStyle'])->toBe('width: 320px; height: 180px')
        ->and($data['figureClasses'])->toContain('mx-auto')
        ->and($data['imageClasses'])->toContain('mx-auto');
});

it('keeps spacing without emitting media markup when the Image has no media', function () {
    expect(view('twill-wcms::site.blocks.image', blocksImageFormViewData())->render())
        ->not->toContain('<img')
        ->not->toContain('<figure')
        ->toContain('pt-2', 'mt-12');
});

it('renders a captioned Image with its dimensions and centering', function () {
    $withMedia = view('twill-wcms::site.blocks.image', [
        ...blocksImageFormViewData(),
        'hasImage' => true,
        'hasCaption' => true,
        'caption' => '<p>Caption</p>',
        'imageSource' => '/image.jpg',
        'imageAlt' => 'Image',
    ])->render();

    expect($withMedia)->toContain(
        '<figure class="block mx-auto">',
        'style="width: 320px; height: 180px"',
        '<figcaption',
    );
});

function blocksImageFormCaptionMarkup(mixed $caption, bool $hasMedia = true): array
{
    $image = new Image;
    $image->block = new Block(['content' => ['image_caption' => [app()->getLocale() => $caption]]]);
    $image->block->setRelation('medias', collect());
    $data = [
        ...$image->render()->getData(),
        'hasImage' => $hasMedia,
        'imageSource' => '/image.jpg',
        'imageAlt' => 'Image',
    ];

    return [$data, view('twill-wcms::site.blocks.image', $data)->render()];
}

it('renders rich-text caption formatting as HTML', function () {
    [, $html] = blocksImageFormCaptionMarkup('<p><strong>Example</strong> and <a href="https://example.com">a link</a></p>');

    expect($html)->toContain('<figcaption class="text-center italic"><p><strong>Example</strong> and <a href="https://example.com">a link</a></p></figcaption>')
        ->not->toContain('&lt;strong&gt;');
});

it('omits the figure for captions without readable text', function (mixed $caption) {
    [$data, $html] = blocksImageFormCaptionMarkup($caption);

    expect($data['hasCaption'])->toBeFalse()
        ->and($data['imageClasses'])->not->toContain('mb-2')
        ->and($html)->toContain('<img')->not->toContain('<figure')->not->toContain('<figcaption');
})->with([
    'missing' => [null],
    'empty' => [''],
    'whitespace' => ['   '],
    'empty paragraph' => ['<p></p>'],
    'blank paragraph' => ['<p> </p>'],
    'non-breaking space' => ['<p>&nbsp;</p>'],
    'non-string' => [['caption']],
]);

it('treats the caption "0" as readable text', function () {
    [$data, $html] = blocksImageFormCaptionMarkup('0');

    expect($data['hasCaption'])->toBeTrue()
        ->and($data['imageClasses'])->toContain('mb-2')
        ->and($html)->toContain('<figcaption class="text-center italic">0</figcaption>');
});

it('emits no image, figure or caption without media', function () {
    [, $html] = blocksImageFormCaptionMarkup('<p>Caption</p>', hasMedia: false);

    expect($html)->toContain('block-image')->not->toContain('<img')->not->toContain('<figure');
});

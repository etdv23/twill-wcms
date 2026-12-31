<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Components\Blocks\Gallery;

it('discovers the Gallery component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'gallery');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(Gallery::class);
});

it('loads the Gallery image crops into the block crop registry', function () {
    $cropConfigs = TwillBlocks::getAllCropConfigs();

    expect($cropConfigs['gallery_images']['default'][0]['name'] ?? null)->toBe('default')
        ->and($cropConfigs['gallery_images']['mobile'][0]['name'] ?? null)->toBe('mobile')
        ->and($cropConfigs['gallery_images']['flexible'][0]['name'] ?? null)->toBe('free');
});

describe('Gallery form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'gallery')->first()->renderForm()->render();
    });

    it('binds the content fields and media picker before the settings', function () {
        expect($this->form)->toContain(
            "fieldName('gallery_title')",
            "fieldName('gallery_description')",
            "fieldName('gallery_images')",
            'a17-slideshow',
        )->and(strpos($this->form, "fieldName('gallery_images')"))->toBeLessThan(strpos($this->form, '<details>'));
    });

    it('translates the title and description', function (string $name) {
        preg_match_all('/<a17-locale\b[^>]*>/s', $this->form, $locales);

        expect(array_filter($locales[0], fn ($tag) => str_contains($tag, "fieldName('$name')")))->not->toBeEmpty();
    })->with(['gallery_title', 'gallery_description']);

    it('shares images across locales and allows at most 20', function () {
        preg_match_all('/<a17-locale\b[^>]*>/s', $this->form, $locales);
        preg_match('/<a17-slideshow\b[^>]*>/s', $this->form, $media);

        expect(array_filter($locales[0], fn ($tag) => str_contains($tag, 'gallery_images')))->toBeEmpty()
            ->and($media[0] ?? '')->toContain("fieldName('gallery_images')", ':max="20"');
    });

    it('limits the description toolbar to formatting, lists and links', function () {
        preg_match_all('/<a17-locale\b[^>]*>/s', $this->form, $locales);
        $tag = array_values(array_filter($locales[0], fn ($tag) => str_contains($tag, "fieldName('gallery_description')")))[0] ?? '';
        preg_match('/options: (\{.*?\}\}),/s', html_entity_decode($tag), $options);
        $toolbar = json_decode($options[1] ?? '', true, flags: JSON_THROW_ON_ERROR)['modules']['toolbar'];

        expect($toolbar)->toBe(['bold', 'italic', 'underline', 'link', 'bullet', 'ordered'])
            ->and($toolbar)->not->toContain('image', 'video');
    });

    it('defaults presentation to grid and offers grid and carousel', function () {
        preg_match('/<a17-vselect\b[^>]*fieldName\(\'gallery_presentation\'\)[^>]*>/s', $this->form, $select);
        preg_match('/:options=\'([^\']*)\'/s', $select[0] ?? '', $options);

        expect(array_column(json_decode(html_entity_decode($options[1] ?? ''), true, flags: JSON_THROW_ON_ERROR), 'value'))
            ->toBe(['grid', 'carousel'])
            ->and($select[0])->toContain(':selected="{&quot;value&quot;:&quot;grid&quot;,&quot;label&quot;:&quot;Grid&quot;}"');
    });

    it('shows the carousel checkboxes only for carousel, kept alive and checked by default', function () {
        expect(preg_match(
            '/<a17-connectorfield\b(?=[^>]*field-name="fieldName\(\'gallery_presentation\'\)")(?=[^>]*required-field-values="\'carousel\'")(?=[^>]*:keep-alive="true")[^>]*>(.*?)<\/a17-connectorfield>/s',
            $this->form,
            $connected,
        ))->toBe(1);

        foreach (['gallery_show_controls', 'gallery_show_indicators'] as $name) {
            preg_match('/<a17-singlecheckbox[^>]*fieldName\(\''.$name.'\'\)[^>]*>/s', $connected[1], $checkbox);

            expect($checkbox[0] ?? '')->toContain(':initial-value="true"');
        }
    });

    it('places fields in the layout, spacing and advanced tabs', function (string $slot, array $names) {
        expect(preg_match('/<template slot="'.$slot.'">(.*?)<\/template>/s', $this->form, $section))->toBe(1);

        foreach ($names as $name) {
            expect($section[1])->toContain("fieldName('$name')");
        }
    })->with([
        'layout' => ['layout', ['gallery_presentation', 'gallery_show_controls', 'gallery_show_indicators']],
        'spacing' => ['spacing', [
            'gallery_padding_top',
            'gallery_padding_right',
            'gallery_padding_bottom',
            'gallery_padding_left',
            'gallery_margin_top',
            'gallery_margin_right',
            'gallery_margin_bottom',
            'gallery_margin_left',
        ]],
        'advanced' => ['advanced', ['gallery_anchor', 'gallery_html_classes']],
    ]);

    it('defaults padding to zero and margin to Auto', function (string $family, string $side, string $utility) {
        preg_match('/<a17-vselect\b[^>]*fieldName\(\'gallery_'.$family.'_'.$side.'\'\)[^>]*>/s', $this->form, $select);

        [$default, $label] = $family === 'margin' ? ['auto', 'Auto'] : [$utility.'-0', '0'];
        expect($select[0] ?? '')->toContain(':selected="{&quot;value&quot;:&quot;'.$default.'&quot;,&quot;label&quot;:&quot;'.$label.'&quot;}"');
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
});

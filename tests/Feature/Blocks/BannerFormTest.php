<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Components\BlockFormField\BannerFormField;
use Etdv\Wcms\Twill\Components\Blocks\Banner;
use Illuminate\Support\Facades\Validator;

it('discovers the Banner component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'banner');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(Banner::class);
});

it('offers the Banner option vocabulary', function (string $method, array $arguments, array $expected) {
    expect(array_column(BannerFormField::make()->{$method}(...$arguments), 'value'))->toBe($expected);
})->with([
    'presets' => ['getPresetOptions', [], ['banner', 'hero']],
    'content alignment' => ['getContentAlignmentOptions', [], ['left', 'center', 'right']],
    'image position' => ['getImagePositionOptions', [], ['left', 'right']],
    'background mode' => ['getBackgroundModeOptions', [], ['none', 'solid', 'gradient', 'image']],
    'text theme' => ['getTextThemeOptions', [], ['dark', 'light']],
    'gradient direction' => ['getGradientDirectionOptions', [], ['top-bottom', 'left-right', 'top-left-bottom-right', 'top-right-bottom-left']],
    'border style' => ['getBorderStyleOptions', [], ['none', 'solid', 'dashed', 'dotted', 'double']],
    'border width' => ['getBorderWidthOptions', [], ['1', '2', '4', '8']],
    'border radius' => ['getBorderRadiusOptions', [], ['none', 'xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl']],
    'padding top' => ['getSpacingOptions', ['pt'], ['pt-0', 'pt-2', 'pt-4', 'pt-6', 'pt-8', 'pt-12']],
    'padding right' => ['getSpacingOptions', ['pr'], ['pr-0', 'pr-2', 'pr-4', 'pr-6', 'pr-8', 'pr-12']],
    'padding bottom' => ['getSpacingOptions', ['pb'], ['pb-0', 'pb-2', 'pb-4', 'pb-6', 'pb-8', 'pb-12']],
    'padding left' => ['getSpacingOptions', ['pl'], ['pl-0', 'pl-2', 'pl-4', 'pl-6', 'pl-8', 'pl-12']],
    'margin top' => ['getSpacingOptions', ['mt'], ['auto', 'mt-0', 'mt-2', 'mt-4', 'mt-6', 'mt-8', 'mt-12']],
    'margin right' => ['getSpacingOptions', ['mr'], ['auto', 'mr-0', 'mr-2', 'mr-4', 'mr-6', 'mr-8', 'mr-12']],
    'margin bottom' => ['getSpacingOptions', ['mb'], ['auto', 'mb-0', 'mb-2', 'mb-4', 'mb-6', 'mb-8', 'mb-12']],
    'margin left' => ['getSpacingOptions', ['ml'], ['auto', 'ml-0', 'ml-2', 'ml-4', 'ml-6', 'ml-8', 'ml-12']],
    'heading level' => ['getHeadingLevelOptions', [], ['h1', 'h2', 'h3']],
]);

it('registers the Banner crop roles', function (string $role) {
    expect(TwillBlocks::getAllCropConfigs()[$role]['default'][0]['name'] ?? null)->toBe('default')
        ->and(TwillBlocks::getAllCropConfigs(true))->toHaveKey('block_'.$role);
})->with(['banner_side_image', 'banner_background_image']);

describe('Banner form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'banner')->first()->renderForm()->render();
    });

    it('binds every Banner field to its block', function () {
        foreach ([
            'banner_surtitle',
            'banner_title',
            'banner_subtitle',
            'banner_description',
            'banner_side_image',
            'banner_preset',
            'banner_content_alignment',
            'banner_image_position',
            'banner_background_mode',
            'banner_background_color',
            'banner_gradient_direction',
            'banner_background_image',
            'banner_text_theme',
            'banner_padding_top',
            'banner_padding_right',
            'banner_padding_bottom',
            'banner_padding_left',
            'banner_margin_top',
            'banner_margin_right',
            'banner_margin_bottom',
            'banner_margin_left',
            'banner_border_style',
            'banner_border_width',
            'banner_border_radius',
            'banner_border_color',
            'banner_anchor',
            'banner_html_classes',
            'banner_heading_level',
        ] as $name) {
            expect($this->form)->toContain("fieldName('$name')");
        }

        expect(substr_count($this->form, '<div class="wcms-spacing-settings">'))->toBe(1);
    });

    it('translates the Banner content fields and media', function () {
        foreach (['banner_surtitle', 'banner_title', 'banner_subtitle', 'banner_description'] as $name) {
            expect($this->form)->toMatch('/<a17-locale\b[^>]*'.preg_quote("fieldName('$name')", '/').'[^>]*>/s');
        }

        expect($this->form)->toContain('crop-context="block_banner_side_image"', 'crop-context="block_banner_background_image"');
    });

    it('renders every Banner settings tab', function () {
        foreach (['layout', 'background', 'border', 'spacing', 'advanced'] as $slot) {
            expect($this->form)->toContain('<template slot="'.$slot.'">');
        }
    });

    it('shows border width and color only when a border style is chosen', function () {
        expect($this->form)->toMatch(
            '/<a17-connectorfield\b(?=[^>]*field-name="fieldName\(\'banner_border_style\'\)")(?=[^>]*required-field-values="\'none\'")(?=[^>]*:is-value-equal="false")(?=[^>]*:keep-alive="true")[^>]*>/s',
        );
    });

    it('limits the Button and Gradient color groups', function () {
        expect($this->form)
            ->toContain("repeaterName('banner_buttons')", "repeaterName('banner_gradient_colors')")
            ->toMatch('/<a17-repeater\b[^>]*type="button"[^>]*:max="3"/s')
            ->toMatch('/<a17-repeater\b[^>]*type="gradient-color"[^>]*:max="4"/s');
    });

    it('connects exactly the background controls to the background mode', function () {
        foreach (['solid', 'gradient', 'image'] as $mode) {
            expect($this->form)->toMatch(
                '/<a17-connectorfield\b(?=[^>]*field-name="fieldName\(\'banner_background_mode\'\)")(?=[^>]*required-field-values="\''
                    .$mode.'\'")(?=[^>]*:keep-alive="true")[^>]*>/s',
            );
        }

        expect(substr_count($this->form, '<a17-connectorfield'))->toBe(4);
    });

    it('renders the Banner defaults', function () {
        expect($this->form)->toContain(
            '&quot;value&quot;:&quot;banner&quot;',
            '&quot;value&quot;:&quot;left&quot;',
            '&quot;value&quot;:&quot;right&quot;',
            '&quot;value&quot;:&quot;none&quot;',
            '&quot;value&quot;:&quot;dark&quot;',
            '&quot;value&quot;:&quot;h2&quot;',
            '&quot;value&quot;:&quot;pt-0&quot;',
            '&quot;value&quot;:&quot;pr-0&quot;',
            '&quot;value&quot;:&quot;pb-0&quot;',
            '&quot;value&quot;:&quot;pl-0&quot;',
            ':selected="{&quot;value&quot;:&quot;auto&quot;,&quot;label&quot;:&quot;Auto&quot;}"',
        );
    });
});

it('accepts valid Banner editor values', function () {
    expect(Validator::make([
        'banner_preset' => 'hero',
        'banner_content_alignment' => 'center',
        'banner_image_position' => 'left',
        'banner_background_mode' => 'gradient',
        'banner_background_color' => '#12AbEF',
        'banner_text_theme' => 'light',
        'banner_gradient_direction' => 'left-right',
        'banner_heading_level' => 'h1',
        'banner_border_style' => 'double',
        'banner_border_width' => '8',
        'banner_border_radius' => '3xl',
        'banner_border_color' => '#12AbEF',
    ], (new Banner)->getValidationRules())->passes())->toBeTrue();
});

it('rejects invalid Banner editor values', function (string $field, string $invalid) {
    expect(Validator::make([$field => $invalid], (new Banner)->getValidationRules())->passes())->toBeFalse();
})->with([
    ['banner_preset', 'billboard'],
    ['banner_content_alignment', 'justify'],
    ['banner_image_position', 'center'],
    ['banner_background_mode', 'video'],
    ['banner_background_color', '#123;bad'],
    ['banner_text_theme', 'automatic'],
    ['banner_gradient_direction', 'circle'],
    ['banner_heading_level', 'script'],
    ['banner_border_style', 'groove'],
    ['banner_border_width', '3'],
    ['banner_border_radius', 'full'],
    ['banner_border_color', '#123;bad'],
]);

<?php

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Block;
use A17\Twill\Services\Blocks\RenderData;
use Etdv\Wcms\Twill\Components\Blocks\Group;
use Etdv\Wcms\Twill\Components\Support\GroupData;
use Illuminate\Support\Facades\Validator;

function blocksGroupFormChildren(string $markup): object
{
    return new class($markup)
    {
        public function __construct(private readonly string $markup) {}

        public function renderChildren(string $name): string
        {
            return $name === 'group_items' ? $this->markup : '';
        }
    };
}

it('discovers the Group component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'group');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(Group::class);
});

it('registers the Group background image crop role', function () {
    expect(TwillBlocks::getAllCropConfigs()['group_background_image']['default'][0]['name'] ?? null)->toBe('default')
        ->and(TwillBlocks::getAllCropConfigs(true))->toHaveKey('block_group_background_image');
});

describe('Group form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'group')->first()->renderForm()->render();
    });

    it('binds every Group field and no removed field', function () {
        foreach ([
            'layout',
            'gap',
            'distribution',
            'group_background_mode',
            'group_background_color',
            'group_text_theme',
            'group_gradient_direction',
            'group_background_image',
            'group_padding_top',
            'group_padding_right',
            'group_padding_bottom',
            'group_padding_left',
            'group_margin_top',
            'group_margin_right',
            'group_margin_bottom',
            'group_margin_left',
            'group_border_style',
            'group_border_width',
            'group_border_radius',
            'group_border_color',
            'anchor',
            'html_classes',
        ] as $name) {
            expect($this->form)->toContain("fieldName('$name')");
        }

        expect(substr_count($this->form, '<div class="wcms-spacing-settings">'))->toBe(1)
            ->and($this->form)
            ->not->toContain("fieldName('margin')")
            ->not->toContain("fieldName('padding')");
    });

    it('renders every Group settings tab', function () {
        foreach (['layout', 'background', 'border', 'spacing', 'advanced'] as $slot) {
            expect($this->form)->toContain('<template slot="'.$slot.'">');
        }
    });

    it('shows border width and color only when a border style is chosen', function () {
        expect($this->form)->toMatch(
            '/<a17-connectorfield\b(?=[^>]*field-name="fieldName\(\'group_border_style\'\)")(?=[^>]*required-field-values="\'none\'")(?=[^>]*:is-value-equal="false")(?=[^>]*:keep-alive="true")[^>]*>/s',
        );
    });

    it('limits the Gradient colors group', function () {
        expect($this->form)->toContain("repeaterName('group_gradient_colors')")
            ->toMatch('/<a17-repeater\b[^>]*type="gradient-color"[^>]*:max="4"/s');
    });

    it('connects the background controls to the background mode', function (string $mode) {
        expect($this->form)->toMatch(
            '/<a17-connectorfield\b(?=[^>]*field-name="fieldName\(\'group_background_mode\'\)")(?=[^>]*required-field-values="\''
                .$mode.'\'")(?=[^>]*:keep-alive="true")[^>]*>/s',
        );
    })->with(['solid', 'gradient', 'image']);

    it('renders the Group background defaults and translated background media', function () {
        expect($this->form)->toContain(
            '&quot;value&quot;:&quot;none&quot;',
            '&quot;value&quot;:&quot;dark&quot;',
            '&quot;value&quot;:&quot;top-bottom&quot;',
            'crop-context="block_group_background_image"',
        );
    });

    it('nests the Group items editor with a stack default', function () {
        expect($this->form)->toContain("nestedEditorName('group_items')", '&quot;value&quot;:&quot;stack&quot;');
    });

    it('shows row settings only for the row layout', function () {
        expect($this->form)->toContain(
            ':field-name="fieldName(\'layout\')"',
            ':required-field-values="\'row\'"',
            ':keep-alive="true"',
        );
    });

    it('renders the Group spacing and layout defaults', function () {
        expect($this->form)->toContain(
            '&quot;value&quot;:&quot;pt-0&quot;',
            '&quot;value&quot;:&quot;pr-0&quot;',
            '&quot;value&quot;:&quot;pb-0&quot;',
            '&quot;value&quot;:&quot;pl-0&quot;',
            ':selected="{&quot;value&quot;:&quot;auto&quot;,&quot;label&quot;:&quot;Auto&quot;}"',
            '&quot;value&quot;:&quot;gap-6&quot;',
            '&quot;value&quot;:&quot;start&quot;',
        );
    });
});

it('accepts valid Group editor values', function () {
    expect(Validator::make([
        'group_background_mode' => 'gradient',
        'group_background_color' => '#12AbEF',
        'group_text_theme' => 'light',
        'group_gradient_direction' => 'left-right',
        'group_border_style' => 'dashed',
        'group_border_width' => '2',
        'group_border_radius' => 'lg',
        'group_border_color' => '#1E40AF',
    ], (new Group)->getValidationRules())->passes())->toBeTrue();
});

it('rejects invalid Group editor values', function (string $field, string $invalid) {
    expect(Validator::make([$field => $invalid], (new Group)->getValidationRules())->passes())->toBeFalse();
})->with([
    ['group_background_mode', 'video'],
    ['group_background_color', '#123;bad'],
    ['group_text_theme', 'automatic'],
    ['group_gradient_direction', 'circle'],
    ['group_border_style', 'groove'],
    ['group_border_width', '3'],
    ['group_border_radius', 'full'],
    ['group_border_color', '#123;bad'],
]);

it('prepares a complete Group', function () {
    $preparedGroup = GroupData::prepare(
        values: [
            'layout' => 'row',
            'gap' => 'gap-2',
            'distribution' => 'center',
            'backgroundMode' => 'gradient',
            'theme' => 'light',
            'gradientDirection' => 'left-right',
            'padding' => ['top' => 'pt-12', 'right' => 8, 'bottom' => 'pb-6', 'left' => '4'],
            'margin' => ['top' => 'mt-2', 'right' => 4, 'bottom' => 'mb-8', 'left' => '12'],
            'border' => ['style' => 'dashed', 'width' => '2', 'radius' => 'lg', 'color' => '#1e40af'],
            'anchor' => 'feature:group',
            'additionalClasses' => 'featured campaign invalid:utility <bad>',
        ],
        gradientItems: [['color' => '#112233'], ['color' => '#445566']],
    );

    foreach ([
        'anchor' => 'feature:group',
        'backgroundMode' => 'gradient',
        'backgroundStyle' => 'background-image: linear-gradient(to right, #112233 0%, #445566 100%)',
        'sectionStyle' => 'border-color: #1E40AF',
        'theme' => 'light',
        'layout' => 'row',
    ] as $key => $expected) {
        expect($preparedGroup[$key])->toBe($expected, "Prepared Group value $key is incorrect");
    }

    expect($preparedGroup['sectionClasses'])
        ->toContain('text-white', 'pt-12', 'pr-8', 'pb-6', 'pl-4', 'mt-2', 'mr-4', 'mb-8', 'ml-12', 'border-dashed', 'border-2', 'rounded-lg', 'featured', 'campaign')
        ->not->toContain('invalid:utility')
        ->not->toContain('<bad>')
        ->and($preparedGroup['contentClasses'])->toContain('md:flex-row', 'md:flex-wrap', 'gap-2', 'md:justify-center');
});

it('falls back for malformed Group values', function () {
    $fallbackGroup = GroupData::prepare(values: [
        'layout' => 'columns',
        'gap' => 'gap-12',
        'distribution' => 'between',
        'backgroundMode' => 'solid',
        'backgroundColor' => 'red; display:none',
        'theme' => 'automatic',
        'padding' => ['top' => '10', 'right' => -1, 'bottom' => null, 'left' => 'full'],
        'margin' => ['top' => 'pt-4', 'right' => 'ml-4', 'bottom' => null, 'left' => 'full'],
        'legacyPadding' => 'p-12',
        'anchor' => 'bad anchor" onclick="alert(1)',
        'additionalClasses' => ['malformed'],
    ]);

    foreach ([
        'anchor' => null,
        'backgroundMode' => 'none',
        'backgroundStyle' => null,
        'sectionStyle' => null,
        'theme' => 'dark',
        'layout' => 'stack',
    ] as $key => $expected) {
        expect($fallbackGroup[$key])->toBe($expected, "Malformed Group fallback $key is incorrect");
    }

    expect($fallbackGroup['sectionClasses'])
        ->toContain('mx-auto', 'pt-0', 'pr-0', 'pb-0', 'pl-0', 'text-slate-900', 'rounded-none')
        ->and($fallbackGroup['sectionClasses'].' '.$fallbackGroup['contentClasses'])
        ->not->toContain('m-12')
        ->not->toContain('p-12')
        ->not->toContain('md:flex-row')
        ->not->toContain('md:justify-between');
});

it('renders the Group layout, spacing, background and border', function (
    string $layout,
    ?string $gap,
    ?string $distribution,
    array $padding,
    array $margin,
    string $expectedGap,
    bool $isRow,
) {
    [$paddingTop, $paddingRight, $paddingBottom, $paddingLeft] = $padding;
    [$marginTop, $marginRight, $marginBottom, $marginLeft] = $margin;
    $group = new Group;
    $group->block = new Block(['content' => [
        'layout' => $layout,
        'gap' => $gap,
        'distribution' => $distribution,
        'margin' => 'm-12',
        'padding' => 'p-12',
        'group_padding_top' => $paddingTop,
        'group_padding_right' => $paddingRight,
        'group_padding_bottom' => $paddingBottom,
        'group_padding_left' => $paddingLeft,
        'group_margin_top' => $marginTop,
        'group_margin_right' => $marginRight,
        'group_margin_bottom' => $marginBottom,
        'group_margin_left' => $marginLeft,
        'group_background_mode' => 'solid',
        'group_background_color' => '#123456',
        'group_text_theme' => 'light',
        'group_border_style' => 'solid',
        'group_border_width' => '4',
        'group_border_radius' => 'xl',
        'group_border_color' => '#1e40af',
        'anchor' => 'feature',
        'html_classes' => 'featured',
    ]]);
    $group->block->setRelation('medias', collect());
    $html = $group->render()->with('renderData', blocksGroupFormChildren('<span>Child</span>'))->render();
    $expectedPadding = array_map(
        fn ($value, $utility) => in_array($value, [null, 'invalid'], true) ? $utility.'-0' : $value,
        $padding,
        ['pt', 'pr', 'pb', 'pl'],
    );
    $expectedMargin = array_map(
        fn ($value, $utility) => in_array($value, [null, 'invalid', 'pt-4', 'ml-4'], true) ? '' : (str_contains($value, '-') ? $value : $utility.'-'.$value),
        $margin,
        ['mt', 'mr', 'mb', 'ml'],
    );

    expect(str_contains($html, 'md:flex-row'))->toBe($isRow)
        ->and(str_contains($html, 'md:justify-'))->toBe($isRow)
        ->and($html)->toContain($expectedGap, ...$expectedPadding, ...$expectedMargin)
        ->not->toMatch('/(?:^|\s)m-12(?=\s|")/')
        ->not->toMatch('/(?:^|\s)p-12(?=\s|")/')
        ->toContain(
            'id="feature"',
            'featured',
            'text-white',
            'border-solid',
            'border-4',
            'rounded-xl',
            'style="border-color: #1E40AF"',
            'background-color: #123456',
        )
        ->and(substr_count($html, '<span>Child</span>'))->toBe(1);

    if ($isRow) {
        expect($html)->toContain('md:justify-'.($distribution ?? 'start'));
    }
})->with([
    'stack' => ['stack', '0', 'between', ['pt-12', 'pr-8', 'pb-6', 'pl-4'], ['mt-2', 'mr-4', 'mb-8', 'ml-12'], 'gap-6', false],
    'row centered' => ['row', 'gap-2', 'center', ['pt-6', 'pr-4', 'pb-2', 'pl-0'], ['mt-12', 'mr-8', 'mb-4', 'ml-2'], 'gap-2', true],
    'row zero gap with bare margins' => ['row', '0', 'between', ['pt-4', 'pr-6', 'pb-8', 'pl-12'], ['2', '4', '8', '12'], 'gap-0', true],
    'row bare gap without spacing' => ['row', '10', 'evenly', [null, null, null, null], [null, null, null, null], 'gap-10', true],
    'row invalid spacing' => ['row', '12', 'end', ['invalid', 'invalid', 'invalid', 'invalid'], ['pt-4', 'ml-4', 'invalid', 'invalid'], 'gap-12', true],
    'row defaults' => ['row', null, null, [null, null, null, null], [null, null, null, null], 'gap-6', true],
]);

it('builds the Group gradient only from its own gradient children', function () {
    $gradientRepeater = TwillBlocks::getRepeaters()->where('name', 'gradient-color')->first();

    expect($gradientRepeater)->not->toBeNull();

    $gradientChild = function (int $id, string $parentEditorName, string $color) use ($gradientRepeater) {
        $child = clone $gradientRepeater;
        $block = new Block(['content' => ['color' => $color]]);
        $block->id = $id;
        $child->setRenderData(new RenderData($block, 'default', [], parentEditorName: $parentEditorName));

        return $child;
    };
    $group = new Group;
    $group->block = new Block(['content' => [
        'group_background_mode' => 'gradient',
        'group_gradient_direction' => 'left-right',
    ]]);
    $group->block->setRelation('medias', collect());
    $group->renderData = new RenderData($group->block, 'default', [
        $gradientChild(101, 'group_gradient_colors', '#112233'),
        $gradientChild(102, 'group_items', '#FF0000'),
        $gradientChild(103, 'group_gradient_colors', '#445566'),
    ]);

    expect($group->render()->getData()['backgroundStyle'])
        ->toBe('background-image: linear-gradient(to right, #112233 0%, #445566 100%)')
        ->not->toContain('#FF0000');
});

it('renders a decorative Group background image around its nested content', function () {
    $imageMarkup = view('twill-wcms::site.blocks.group', GroupData::prepare(
        values: ['backgroundMode' => 'image', 'theme' => 'dark'],
        backgroundImage: '/storage/group background.jpg',
    ) + ['renderData' => blocksGroupFormChildren('<span>Image child</span>')])->render();

    expect(substr_count($imageMarkup, 'aria-hidden="true"'))->toBe(2)
        ->and($imageMarkup)->not->toContain('<img')
        ->and($imageMarkup)->toContain('bg-black/30', 'background-image: url(&quot;/storage/group background.jpg&quot;)')
        ->and(substr_count($imageMarkup, '<span>Image child</span>'))->toBe(1);
});

it('emits no root style for a Group without a border color and keeps its default radius', function () {
    $uncoloredMarkup = view('twill-wcms::site.blocks.group', GroupData::prepare(values: []) + [
        'renderData' => blocksGroupFormChildren('<span>Image child</span>'),
    ])->render();

    expect($uncoloredMarkup)->not->toContain('style="')
        ->toContain('rounded-none');
});

it('ships the Group utilities in the compiled CSS', function () {
    $packageRoot = dirname(__DIR__, 3);
    $manifest = json_decode(file_get_contents($packageRoot.'/dist/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    $compiledCss = file_get_contents($packageRoot.'/dist/'.$manifest['resources/css/tw.css']['file']);

    expect($compiledCss)->toContain(
        '.isolate',
        '.-z-20',
        '.bg-cover',
        '.text-white',
        '.pt-12',
        '.pr-8',
        '.pb-6',
        '.pl-4',
        '.md\\:flex-row',
    );
});

it('shows the same default gap in the form that a Row Group without a saved gap renders', function () {
    $form = TwillBlocks::getBlocks()->where('name', 'group')->first()->renderForm()->render();
    preg_match_all('/<a17-vselect\b[^>]*>/s', $form, $selects);
    $select = collect($selects[0])->first(fn (string $tag): bool => str_contains($tag, "fieldName('gap')"));
    preg_match('/:selected="\{&quot;value&quot;:&quot;([^&]*)&quot;/', (string) $select, $selected);

    $withoutGap = GroupData::prepare(values: ['layout' => 'row'])['contentClasses'];
    $withDefault = GroupData::prepare(values: ['layout' => 'row', 'gap' => $selected[1] ?? null])['contentClasses'];

    expect($selected[1] ?? null)->toBe('gap-6')
        ->and(explode(' ', $withoutGap))->toContain('gap-6')
        ->and($withDefault)->toBe($withoutGap);
});

it('falls back to defaults for non-string Group layout values', function (mixed $value) {
    $prepared = GroupData::prepare(values: ['layout' => 'row', 'gap' => $value, 'distribution' => $value]);
    $stacked = GroupData::prepare(values: ['layout' => $value]);

    expect($prepared['contentClasses'])->toContain('gap-6', 'md:justify-start')
        ->and($stacked['layout'])->toBe('stack');
})->with([
    'array' => [['between']],
    'object' => [new stdClass],
    'integer' => [42],
]);

it('rejects unsupported Group layout input', function (string $field, mixed $value) {
    expect(Validator::make([$field => $value], (new Group)->getValidationRules())->passes())->toBeFalse();
})->with([
    ['layout', 'columns'],
    ['layout', ['row']],
    ['gap', 'gap-5'],
    ['distribution', 'diagonal'],
]);

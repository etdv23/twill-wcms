<?php

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Components\Blocks\Grid;
use Illuminate\Support\Facades\Validator;

function blocksGridFormClasses(array $content): string
{
    $grid = new Grid;
    $grid->block = new Block(['content' => $content]);

    return $grid->render()->getData()['classes'];
}

it('discovers the Grid component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'grid');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(Grid::class);
});

describe('Grid form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'grid')->first()->renderForm()->render();
    });

    it('binds every Grid field and no legacy spacing field', function () {
        foreach ([
            'anchor',
            'html_classes',
            'mobile_columns',
            'tablet_columns',
            'desktop_columns',
            'gap',
            'alignment',
            'grid_padding_top',
            'grid_padding_right',
            'grid_padding_bottom',
            'grid_padding_left',
            'grid_margin_top',
            'grid_margin_right',
            'grid_margin_bottom',
            'grid_margin_left',
        ] as $name) {
            expect($this->form)->toContain("fieldName('$name')");
        }

        expect($this->form)
            ->not->toContain("fieldName('margin')")
            ->not->toContain("fieldName('padding')");
    });

    it('renders the Grid tabs and one shared spacing group', function () {
        foreach (['columns', 'layout', 'spacing', 'advanced'] as $slot) {
            expect($this->form)->toContain('<template slot="'.$slot.'">');
        }

        expect($this->form)->toContain("id: 'layout', label: 'Layout'")
            ->not->toContain('Layout &amp; spacing')
            ->and(substr_count($this->form, '<div class="wcms-spacing-settings">'))->toBe(1);
    });

    it('nests the Grid columns editor', function () {
        expect($this->form)->toContain("nestedEditorName('grid_items')");
    });

    it('renders the Grid defaults', function () {
        expect($this->form)->toContain(
            '&quot;value&quot;:&quot;stretch&quot;',
            '&quot;value&quot;:&quot;gap-6&quot;',
            '&quot;value&quot;:&quot;pt-0&quot;',
            '&quot;value&quot;:&quot;pr-0&quot;',
            '&quot;value&quot;:&quot;pb-0&quot;',
            '&quot;value&quot;:&quot;pl-0&quot;',
            ':selected="{&quot;value&quot;:&quot;auto&quot;,&quot;label&quot;:&quot;Auto&quot;}"',
        );
    });

    it('offers the Grid column options and defaults', function (string $name, string $prefix, string $expectedDefault) {
        preg_match_all('/<a17-vselect\b[^>]*>/s', $this->form, $selects);
        $matching = array_values(array_filter($selects[0], fn ($tag) => str_contains($tag, "fieldName('$name')")));
        preg_match('/:options=\'([^\']*)\'/s', $matching[0] ?? '', $options);
        $decoded = json_decode(html_entity_decode($options[1] ?? '[]'), true, flags: JSON_THROW_ON_ERROR);

        expect($matching)->toHaveCount(1)
            ->and(array_column($decoded, 'value'))->toBe(array_map(fn (int $count): string => $prefix.$count, range(1, 12)))
            ->and(array_column($decoded, 'label'))->toBe(array_map(strval(...), range(1, 12)))
            ->and($matching[0])->toContain(':selected="{&quot;value&quot;:&quot;'.$expectedDefault.'&quot;');
    })->with([
        ['mobile_columns', 'grid-cols-', 'grid-cols-1'],
        ['tablet_columns', 'md:grid-cols-', 'md:grid-cols-12'],
        ['desktop_columns', 'lg:grid-cols-', 'lg:grid-cols-12'],
    ]);
});

it('renders the Grid anchor only when present', function (string $anchor, bool $hasId) {
    $renderData = new class
    {
        public function renderChildren(string $name): string
        {
            return $name === 'grid_items' ? '<span>Child</span>' : '';
        }
    };

    $html = view('twill-wcms::site.blocks.grid', ['anchor' => $anchor, 'classes' => 'grid', 'renderData' => $renderData])->render();

    expect(str_contains($html, 'id="'.$anchor.'"'))->toBe($hasId)
        ->and($html)->toContain('<span>Child</span>');

    if (! $hasId) {
        expect($html)->not->toContain(' id=');
    }
})->with([
    'with anchor' => ['section-one', true],
    'without anchor' => ['', false],
]);

it('appends custom classes and ignores legacy spacing', function () {
    $classes = blocksGridFormClasses([
        'html_classes' => 'featured wide',
        'margin' => 'm-8',
        'padding' => 'p-12',
    ]);

    expect($classes)->toEndWith('items-stretch featured wide')
        ->toContain('gap-6 pt-0 pr-0 pb-0 pl-0 mx-auto items-stretch')
        ->not->toMatch('/(?:^|\s)[mp]-[0-9]+(?=\s|$)/');
});

it('renders Grid gap and spacing', function (array $content, string $expected) {
    expect(blocksGridFormClasses($content))->toContain($expected)
        ->not->toMatch('/(?:^|\s)[mp]-[0-9]+(?=\s|$)/');
})->with([
    'explicit values' => [[
        'gap' => 'gap-4',
        'grid_padding_top' => 'pt-12',
        'grid_padding_right' => '8',
        'grid_padding_bottom' => 'pb-6',
        'grid_padding_left' => '4',
        'grid_margin_top' => 'mt-2',
        'grid_margin_right' => '4',
        'grid_margin_bottom' => 'mb-8',
        'grid_margin_left' => '12',
    ], 'gap-4 pt-12 pr-8 pb-6 pl-4 mt-2 mr-4 mb-8 ml-12'],
    'bare gap' => [['gap' => '10'], 'gap-10 pt-0 pr-0 pb-0 pl-0 mx-auto items-stretch'],
    'invalid values' => [[
        'gap' => 'invalid',
        'grid_padding_top' => 'mt-4',
        'grid_padding_right' => 'invalid',
        'grid_margin_bottom' => 'pb-4',
        'grid_margin_left' => 'invalid',
    ], 'gap-6 pt-0 pr-0 pb-0 pl-0 mx-auto items-stretch'],
    'legacy values' => [[
        'gap' => 'm-4',
        'margin' => 'm-8',
        'padding' => 'p-12',
    ], 'gap-6 pt-0 pr-0 pb-0 pl-0 mx-auto items-stretch'],
]);

it('renders Grid columns', function (array $content, string $expected) {
    expect(blocksGridFormClasses($content))->toContain('twill-block-grid grid '.$expected.' ');
})->with([
    'prefixed' => [['mobile_columns' => 'grid-cols-2', 'tablet_columns' => 'md:grid-cols-3', 'desktop_columns' => 'lg:grid-cols-1'], 'grid-cols-2 md:grid-cols-3 lg:grid-cols-1'],
    'bare numbers' => [['mobile_columns' => '2', 'tablet_columns' => '3', 'desktop_columns' => '1'], 'grid-cols-2 md:grid-cols-3 lg:grid-cols-1'],
    'different count per breakpoint' => [['mobile_columns' => '2', 'tablet_columns' => '6', 'desktop_columns' => '12'], 'grid-cols-2 md:grid-cols-6 lg:grid-cols-12'],
    'wrong breakpoint prefixes' => [['mobile_columns' => 'md:grid-cols-2', 'tablet_columns' => 'lg:grid-cols-3', 'desktop_columns' => 'grid-cols-1'], 'grid-cols-1 md:grid-cols-12 lg:grid-cols-12'],
    'invalid values' => [['mobile_columns' => 'invalid', 'tablet_columns' => '13', 'desktop_columns' => ['3']], 'grid-cols-1 md:grid-cols-12 lg:grid-cols-12'],
    'empty' => [[], 'grid-cols-1 md:grid-cols-12 lg:grid-cols-12'],
]);

function blocksGridFormSelectedValue(string $form, string $name): ?string
{
    preg_match_all('/<a17-vselect\b[^>]*>/s', $form, $selects);
    $select = collect($selects[0])->first(fn (string $tag): bool => str_contains($tag, "fieldName('$name')"));
    preg_match('/:selected="\{&quot;value&quot;:&quot;([^&]*)&quot;/', (string) $select, $selected);

    return $selected[1] ?? null;
}

it('shows the same default gap in the form that a Grid without a saved gap renders', function () {
    $form = TwillBlocks::getBlocks()->where('name', 'grid')->first()->renderForm()->render();
    $defaultGap = blocksGridFormSelectedValue($form, 'gap');

    expect($defaultGap)->toBe('gap-6')
        ->and(explode(' ', blocksGridFormClasses([])))->toContain($defaultGap)
        ->and(blocksGridFormClasses(['gap' => $defaultGap]))->toBe(blocksGridFormClasses([]));
});

it('falls back to defaults for malformed Grid layout values', function (mixed $value) {
    $classes = blocksGridFormClasses([
        'mobile_columns' => $value,
        'tablet_columns' => $value,
        'desktop_columns' => $value,
        'gap' => $value,
        'alignment' => $value,
    ]);

    expect($classes)->toStartWith('twill-block-grid grid grid-cols-1 md:grid-cols-12 lg:grid-cols-12 gap-6 ')
        ->toContain(' items-stretch');
})->with([
    'array' => [['lg:grid-cols-2']],
    'unknown' => ['diagonal'],
    'missing' => [null],
    'object' => [new stdClass],
]);

it('rejects unsupported Grid layout input', function (string $field, mixed $value) {
    expect(Validator::make([$field => $value], (new Grid)->getValidationRules())->passes())->toBeFalse();
})->with([
    ['alignment', 'diagonal'],
    ['alignment', ['center']],
    ['gap', 'gap-5'],
    ['mobile_columns', 'grid-cols-13'],
    ['tablet_columns', '0'],
    ['tablet_columns', '13'],
    ['desktop_columns', 'lg:grid-cols-0'],
]);

it('accepts supported Grid layout input', function () {
    expect(Validator::make([
        'alignment' => 'center',
        'gap' => 'gap-8',
        'mobile_columns' => 'grid-cols-2',
        'tablet_columns' => '3',
        'desktop_columns' => 'lg:grid-cols-12',
    ], (new Grid)->getValidationRules())->passes())->toBeTrue();
});

it('normalizes the Grid anchor and additional classes', function (mixed $anchor, mixed $classes, ?string $expectedAnchor, string $expectedClasses) {
    $grid = new Grid;
    $grid->block = new Block(['content' => ['anchor' => $anchor, 'html_classes' => $classes]]);
    $data = $grid->render()->getData();

    expect($data['anchor'])->toBe($expectedAnchor)
        ->and($data['classes'])->toEndWith('items-stretch'.($expectedClasses === '' ? '' : ' '.$expectedClasses));
})->with([
    'valid' => ['features', 'my-grid highlight', 'features', 'my-grid highlight'],
    'spaces and unsafe fragments' => ['bad anchor', 'ok "><script> also-ok', null, 'ok also-ok'],
    'non-string' => [['features'], ['my-grid'], null, ''],
]);

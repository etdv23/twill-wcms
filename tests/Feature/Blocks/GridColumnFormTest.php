<?php

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Components\Blocks\GridColumn;
use Illuminate\Support\Facades\Validator;

/**
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function blocksGridColumnData(array $content): array
{
    $column = new GridColumn;
    $column->block = new Block(['content' => $content]);

    return $column->render()->getData();
}

it('discovers the Grid column component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'grid-column');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(GridColumn::class)
        ->and($blocks->first()->title)->toBe('Grid column');
});

describe('Grid column form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'grid-column')->first()->renderForm()->render();
        $this->select = function (string $name): string {
            preg_match_all('/<a17-vselect\b[^>]*>/s', $this->form, $selects);
            $matching = array_values(array_filter($selects[0], fn (string $tag): bool => str_contains($tag, "fieldName('$name')")));
            expect($matching)->toHaveCount(1);

            return $matching[0];
        };
    });

    it('shows nested content before the settings tabs', function () {
        $offsets = array_map(fn (string $needle): int|false => strpos($this->form, $needle), [
            "nestedEditorName('grid_column_items')",
            'Block settings',
            '<template slot="span">',
            '<template slot="layout">',
            '<template slot="spacing">',
            '<template slot="advanced">',
        ]);
        $sorted = $offsets;
        sort($sorted);

        expect($offsets)->not->toContain(false)->toBe($sorted);
    });

    it('binds the text fields', function (string $name) {
        expect($this->form)->toContain("fieldName('$name')");
    })->with(['anchor', 'html_classes']);

    it('offers spans from 1 to 12', function (string $name, string $prefix, string $default) {
        $select = ($this->select)($name);
        preg_match('/:options=\'([^\']*)\'/s', $select, $options);
        $decoded = json_decode(html_entity_decode($options[1] ?? '[]'), true, flags: JSON_THROW_ON_ERROR);

        expect(array_column($decoded, 'value'))->toBe(array_map(fn (int $span): string => $prefix.$span, range(1, 12)))
            ->and(array_column($decoded, 'label'))->toBe(array_map(strval(...), range(1, 12)))
            ->and($select)->toContain(':selected="{&quot;value&quot;:&quot;'.$default.'&quot;');
    })->with([
        ['mobile_span', 'col-span-', 'col-span-1'],
        ['tablet_span', 'md:col-span-', 'md:col-span-12'],
        ['desktop_span', 'lg:col-span-', 'lg:col-span-12'],
    ]);

    it('defaults alignment and spacing', function (string $name, string $default) {
        expect(($this->select)($name))->toContain(':selected="{&quot;value&quot;:&quot;'.$default.'&quot;');
    })->with([
        ['alignment', 'inherit'],
        ['grid_column_padding_top', 'pt-0'],
        ['grid_column_padding_right', 'pr-0'],
        ['grid_column_padding_bottom', 'pb-0'],
        ['grid_column_padding_left', 'pl-0'],
        ['grid_column_margin_top', 'auto'],
        ['grid_column_margin_right', 'auto'],
        ['grid_column_margin_bottom', 'auto'],
        ['grid_column_margin_left', 'auto'],
    ]);
});

it('renders the configured settings', function () {
    expect(blocksGridColumnData([
        'mobile_span' => 'col-span-1',
        'tablet_span' => 'md:col-span-6',
        'desktop_span' => 'lg:col-span-4',
        'alignment' => 'center',
        'grid_column_padding_top' => 'pt-12',
        'grid_column_margin_left' => 'ml-4',
    ])['classes'])->toBe('twill-block-grid-column col-span-1 md:col-span-6 lg:col-span-4 pt-12 pr-0 pb-0 pl-0 ml-4 self-center');
});

it('maps every alignment', function (?string $alignment, string $expected) {
    expect(blocksGridColumnData(['alignment' => $alignment])['classes'])->toEndWith(' '.$expected);
})->with([
    [null, 'self-auto'],
    ['inherit', 'self-auto'],
    ['start', 'self-start'],
    ['center', 'self-center'],
    ['stretch', 'self-stretch'],
]);

it('falls back to defaults for malformed values', function (mixed $value) {
    expect(blocksGridColumnData([
        'mobile_span' => $value,
        'tablet_span' => $value,
        'desktop_span' => $value,
        'alignment' => $value,
        'grid_column_padding_top' => $value,
    ])['classes'])->toBe('twill-block-grid-column col-span-1 md:col-span-12 lg:col-span-12 pt-0 pr-0 pb-0 pl-0 self-auto');
})->with([
    'array' => [['lg:col-span-2']],
    'unknown' => ['diagonal'],
    'missing' => [null],
]);

it('normalizes the anchor and additional classes', function () {
    $valid = blocksGridColumnData(['anchor' => 'aside', 'html_classes' => 'sidebar wide']);
    $invalid = blocksGridColumnData(['anchor' => 'bad anchor', 'html_classes' => 'ok "><script> also-ok']);

    expect($valid['anchor'])->toBe('aside')
        ->and($valid['classes'])->toEndWith(' sidebar wide')
        ->and($invalid['anchor'])->toBeNull()
        ->and($invalid['classes'])->toEndWith('self-auto ok also-ok');
});

it('validates submitted settings', function (string $field, mixed $value, bool $passes) {
    expect(Validator::make([$field => $value], (new GridColumn)->getValidationRules())->passes())->toBe($passes);
})->with([
    ['mobile_span', 'col-span-12', true],
    ['desktop_span', '8', true],
    ['alignment', 'inherit', true],
    ['mobile_span', '0', false],
    ['tablet_span', 'md:col-span-13', false],
    ['desktop_span', 'full', false],
    ['alignment', 'diagonal', false],
]);

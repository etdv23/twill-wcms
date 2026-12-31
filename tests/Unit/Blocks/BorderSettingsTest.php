<?php

use Etdv\Wcms\Twill\Components\BlockFormField\GroupFormField;
use Etdv\Wcms\Twill\Components\Support\Border;
use Illuminate\Support\Facades\Validator;

it('offers the border option vocabulary', function (string $method, array $values, array $labels) {
    $options = GroupFormField::make()->{$method}();

    expect(array_column($options, 'value'))->toBe($values)
        ->and(array_column($options, 'label'))->toBe($labels);
})->with([
    'style' => ['getBorderStyleOptions', ['none', 'solid', 'dashed', 'dotted', 'double'], ['None', 'Solid', 'Dashed', 'Dotted', 'Double']],
    'width' => ['getBorderWidthOptions', ['1', '2', '4', '8'], ['1px', '2px', '4px', '8px']],
    'radius' => ['getBorderRadiusOptions', ['none', 'xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'], ['None', 'XS', 'SM', 'MD', 'LG', 'XL', '2XL', '3XL']],
]);

it('accepts valid border settings', function (array $values) {
    expect(Validator::make($values, Border::rules('test'))->passes())->toBeTrue();
})->with([
    'filled' => [['test_border_style' => 'double', 'test_border_width' => '8', 'test_border_radius' => '3xl', 'test_border_color' => '#12abEF']],
    'empty' => [['test_border_style' => null, 'test_border_width' => null, 'test_border_radius' => null, 'test_border_color' => null]],
]);

it('rejects invalid border settings', function (string $field, string $value) {
    expect(Validator::make([$field => $value], Border::rules('test'))->passes())->toBeFalse();
})->with([
    ['test_border_style', 'groove'],
    ['test_border_width', '3'],
    ['test_border_radius', 'full'],
    ['test_border_color', '#123;bad'],
]);

it('prepares the border presentation', function (array $values, array $expected) {
    expect(Border::prepare($values))->toBe($expected);
})->with([
    'complete' => [
        ['style' => 'dashed', 'width' => '2', 'radius' => 'lg', 'color' => '#1e40af'],
        ['classes' => ['border-dashed', 'border-2', 'rounded-lg'], 'style' => 'border-color: #1E40AF'],
    ],
    'style without color' => [
        ['style' => 'solid', 'color' => null],
        ['classes' => ['border-solid', 'border', 'rounded-none'], 'style' => null],
    ],
    'style none keeps radius only' => [
        ['style' => 'none', 'width' => '8', 'radius' => 'md', 'color' => '#123456'],
        ['classes' => ['rounded-md'], 'style' => null],
    ],
    'empty' => [
        [],
        ['classes' => ['rounded-none'], 'style' => null],
    ],
    'invalid width, radius and color' => [
        ['style' => 'solid', 'width' => '3', 'radius' => 'full', 'color' => '#123;bad'],
        ['classes' => ['border-solid', 'border', 'rounded-none'], 'style' => null],
    ],
    'invalid style' => [
        ['style' => 'groove', 'width' => '4', 'radius' => 'xl', 'color' => '#123456'],
        ['classes' => ['rounded-xl'], 'style' => null],
    ],
]);

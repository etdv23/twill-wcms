<?php

use Etdv\Wcms\Twill\Components\BlockFormField\ImageFormField;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Support\Facades\Validator;

dataset('spacing sides', function () {
    foreach ([
        'padding' => ['top' => 'pt', 'right' => 'pr', 'bottom' => 'pb', 'left' => 'pl'],
        'margin' => ['top' => 'mt', 'right' => 'mr', 'bottom' => 'mb', 'left' => 'ml'],
    ] as $family => $sides) {
        foreach ($sides as $side => $utility) {
            yield "$family $side" => [$family, $side, $utility];
        }
    }
});

it('builds the spacing vocabulary for each side', function (string $family, string $side, string $utility) {
    $expected = array_map(fn (string $size): string => $utility.'-'.$size, ['0', '2', '4', '6', '8', '12']);

    expect(Spacing::classes($utility))->toBe($expected)
        ->and(array_column(Spacing::options($utility), 'value'))->toBe($family === 'margin' ? ['auto', ...$expected] : $expected)
        ->and(Spacing::classFor($utility, 4, $utility.'-0'))->toBe($utility.'-4')
        ->and(Spacing::classFor($utility, '4', $utility.'-0'))->toBe($utility.'-4');
})->with('spacing sides');

it('normalizes per-side spacing values', function () {
    $classes = [
        ...Spacing::classesForSides('padding', [
            'top' => 'pt-12',
            'right' => 'ml-4',
            'bottom' => null,
            'left' => 8,
        ]),
        ...Spacing::classesForSides('margin', [
            'top' => 'mt-2',
            'right' => 'pr-4',
            'bottom' => 'invalid',
            'left' => '12',
        ]),
    ];

    expect($classes)->toBe(['pt-12', 'pr-0', 'pb-0', 'pl-8', 'mt-2', 'ml-12']);
});

it('renders a class for a chosen zero but not for an automatic margin', function () {
    $sides = fn (mixed $value): array => array_fill_keys(['top', 'right', 'bottom', 'left'], $value);

    expect(Spacing::classesForSides('margin', $sides('0')))->toBe(['mt-0', 'mr-0', 'mb-0', 'ml-0'])
        ->and(Spacing::classesForSides('margin', $sides('auto')))->toBe([])
        ->and(Spacing::classesForSides('margin', []))->toBe([])
        ->and(Spacing::classesForSides('padding', []))->toBe(['pt-0', 'pr-0', 'pb-0', 'pl-0']);
});

it('centres the wrapper while a side margin is automatic', function (array $margin, ?string $parentEditor, array $expected) {
    expect(array_slice(Spacing::wrapperClasses(['margin' => $margin, 'parentEditor' => $parentEditor]), 4))->toBe($expected);
})->with([
    'untouched' => [[], null, ['mx-auto']],
    'auto' => [['top' => 'auto', 'right' => 'auto', 'bottom' => 'auto', 'left' => 'auto'], null, ['mx-auto']],
    'vertical only' => [['top' => 'mt-0', 'bottom' => 'mb-8'], null, ['mx-auto', 'mt-0', 'mb-8']],
    'zero on the left' => [['left' => 'ml-0'], null, ['mx-auto', 'ml-0']],
    'zero on both sides' => [['left' => 'ml-0', 'right' => 'mr-0'], null, ['mr-0', 'ml-0']],
    'in a Grid column' => [[], 'grid_column_items', ['mx-auto']],
    'in a Group' => [['left' => 'ml-4'], 'group_items', ['ml-4']],
]);

it('generates per-side spacing rules', function () {
    $rules = [
        ...Spacing::rulesForSides('example', 'padding'),
        ...Spacing::rulesForSides('example', 'margin'),
    ];

    expect(array_keys($rules))->toBe([
        'example_padding_top',
        'example_padding_right',
        'example_padding_bottom',
        'example_padding_left',
        'example_margin_top',
        'example_margin_right',
        'example_margin_bottom',
        'example_margin_left',
    ]);
});

it('validates shared spacing values independently of the block field prefix', function (string $field, string $value, bool $valid) {
    $rules = [
        ...Spacing::rulesForSides('example', 'padding'),
        ...Spacing::rulesForSides('example', 'margin'),
    ];

    expect(Validator::make([$field => $value], $rules)->passes())->toBe($valid);
})->with([
    'matching utility' => ['example_padding_top', 'pt-12', true],
    'supported numeric value' => ['example_margin_left', '2', true],
    'automatic margin' => ['example_margin_left', 'auto', true],
    'automatic padding' => ['example_padding_left', 'auto', false],
    'margin utility on padding' => ['example_padding_top', 'mt-4', false],
    'padding utility on margin' => ['example_margin_right', 'pr-4', false],
    'utility for a different side' => ['example_padding_top', 'pb-4', false],
    'negative value' => ['example_padding_right', '-2', false],
    'unrecognized value' => ['example_margin_bottom', 'full', false],
    'number outside the scale' => ['example_margin_left', '1', false],
]);

it('rejects an unsupported spacing family', function () {
    Spacing::classesForSides('unsupported', []);
})->throws(InvalidArgumentException::class);

it('renders the shared spacing settings groups untranslated, padding before margin', function () {
    $form = view('twill-wcms::admin.partials.fields.spacing-settings', [
        'prefix' => 'image',
        'block' => ImageFormField::make(),
    ])->render();

    expect(substr_count($form, 'wcms-spacing-settings__group'))->toBe(2)
        ->and(strpos($form, 'Padding'))->toBeLessThan(strpos($form, 'Margin'))
        ->and($form)->not->toContain('<a17-locale');

    foreach (['padding' => Spacing::PADDING_SIDES, 'margin' => Spacing::MARGIN_SIDES] as $family => $sides) {
        foreach ($sides as $side => $utility) {
            expect($form)->toContain("fieldName('image_{$family}_{$side}')")
                ->toContain('&quot;value&quot;:&quot;'.$utility.'-0&quot;');
        }
    }
});

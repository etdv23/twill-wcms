<?php

use Etdv\Wcms\Twill\Components\Support\Columns;
use Illuminate\Support\Facades\Validator;

dataset('column utilities', function () {
    foreach ([Columns::COUNT_UTILITY, Columns::SPAN_UTILITY] as $utility) {
        foreach (['mobile' => '', 'tablet' => 'md:', 'desktop' => 'lg:'] as $breakpoint => $variant) {
            yield "$utility $breakpoint" => [$utility, $breakpoint, $variant.$utility.'-'];
        }
    }
});

it('offers every whole number from 1 to 12', function (string $utility, string $breakpoint, string $prefix) {
    $options = Columns::options($utility, $breakpoint);

    expect(array_column($options, 'value'))->toBe(array_map(fn (int $count): string => $prefix.$count, range(1, 12)))
        ->and(array_column($options, 'label'))->toBe(array_map(strval(...), range(1, 12)));
})->with('column utilities');

it('accepts only supported values', function (string $utility, string $breakpoint, string $prefix) {
    $passes = fn (mixed $value): bool => Validator::make(
        ['value' => $value],
        ['value' => Columns::rule($utility, $breakpoint)],
    )->passes();

    expect($passes(null))->toBeTrue()
        ->and($passes('12'))->toBeTrue()
        ->and($passes($prefix.'12'))->toBeTrue()
        ->and($passes('0'))->toBeFalse()
        ->and($passes('13'))->toBeFalse()
        ->and($passes($prefix.'0'))->toBeFalse()
        ->and($passes($prefix.'13'))->toBeFalse()
        ->and($passes([$prefix.'2']))->toBeFalse();
})->with('column utilities');

it('resolves classes and falls back to the breakpoint default', function (string $utility, string $breakpoint, string $prefix) {
    $default = $prefix.($breakpoint === 'mobile' ? '1' : '12');

    expect(Columns::classFor($utility, $breakpoint, $prefix.'8'))->toBe($prefix.'8')
        ->and(Columns::classFor($utility, $breakpoint, '8'))->toBe($prefix.'8')
        ->and(Columns::classFor($utility, $breakpoint, 8))->toBe($prefix.'8');

    foreach ([null, '0', '13', 'full', 'xl:'.$utility.'-3', [$prefix.'3'], new stdClass] as $unsupported) {
        expect(Columns::classFor($utility, $breakpoint, $unsupported))->toBe($default);
    }
})->with('column utilities');

it('refuses an unknown utility or breakpoint', function (string $utility, string $breakpoint) {
    Columns::classes($utility, $breakpoint);
})->with([
    ['row-span', 'mobile'],
    ['col-span', 'watch'],
])->throws(InvalidArgumentException::class);

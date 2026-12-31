<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class Spacing
{
    public const SCALE = ['0', '2', '4', '6', '8', '12'];

    private const CLASSES = [
        'gap' => ['gap-0', 'gap-2', 'gap-4', 'gap-6', 'gap-8', 'gap-12'],
        'm' => ['m-0', 'm-2', 'm-4', 'm-6', 'm-8', 'm-12'],
        'p' => ['p-0', 'p-2', 'p-4', 'p-6', 'p-8', 'p-12'],
        'pt' => ['pt-0', 'pt-2', 'pt-4', 'pt-6', 'pt-8', 'pt-12'],
        'pr' => ['pr-0', 'pr-2', 'pr-4', 'pr-6', 'pr-8', 'pr-12'],
        'pb' => ['pb-0', 'pb-2', 'pb-4', 'pb-6', 'pb-8', 'pb-12'],
        'pl' => ['pl-0', 'pl-2', 'pl-4', 'pl-6', 'pl-8', 'pl-12'],
        'mt' => ['mt-0', 'mt-2', 'mt-4', 'mt-6', 'mt-8', 'mt-12'],
        'mr' => ['mr-0', 'mr-2', 'mr-4', 'mr-6', 'mr-8', 'mr-12'],
        'mb' => ['mb-0', 'mb-2', 'mb-4', 'mb-6', 'mb-8', 'mb-12'],
        'ml' => ['ml-0', 'ml-2', 'ml-4', 'ml-6', 'ml-8', 'ml-12'],
    ];

    public const AUTO = 'auto';

    private const LEGACY_RENDER_ONLY = [
        'gap' => ['gap-10'],
        'm' => ['m-10'],
        'p' => ['p-10'],
    ];

    public const PADDING_SIDES = ['top' => 'pt', 'right' => 'pr', 'bottom' => 'pb', 'left' => 'pl'];

    public const MARGIN_SIDES = ['top' => 'mt', 'right' => 'mr', 'bottom' => 'mb', 'left' => 'ml'];

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(string $utility): array
    {
        $options = array_map(
            fn (string $class, string $label): array => ['value' => $class, 'label' => $label],
            self::classes($utility),
            self::SCALE,
        );

        return in_array($utility, self::MARGIN_SIDES, true)
            ? [['value' => self::AUTO, 'label' => 'Auto'], ...$options]
            : $options;
    }

    /**
     * @return array<int, string>
     */
    public static function classes(string $utility): array
    {
        return self::CLASSES[$utility] ?? throw new \InvalidArgumentException("Unsupported spacing utility [$utility]");
    }

    public static function classFor(string $utility, mixed $value, string $default): string
    {
        $classes = [...self::classes($utility), ...(self::LEGACY_RENDER_ONLY[$utility] ?? [])];
        $value = is_int($value) ? (string) $value : $value;

        if (! is_string($value)) {
            return $default;
        }

        foreach ([$value, $utility.'-'.$value] as $candidate) {
            if (in_array($candidate, $classes, true)) {
                return $candidate;
            }
        }

        return $default;
    }

    public static function rule(string $utility): string
    {
        return 'nullable|in:'.implode(',', array_unique([...array_column(self::options($utility), 'value'), ...self::SCALE]));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<int, string>
     */
    public static function classesForSides(string $family, array $values): array
    {
        $classes = [];

        foreach (self::sidesFor($family) as $side => $utility) {
            $classes[] = self::classFor($utility, $values[$side] ?? null, $family === 'margin' ? '' : $utility.'-0');
        }

        return array_values(array_filter($classes));
    }

    /**
     * Centre blocks with an Auto side margin, except in Groups where flexbox controls distribution.
     *
     * @param  array{padding?: array<string, mixed>, margin?: array<string, mixed>, parentEditor?: ?string, ...}  $values
     * @return array<int, string>
     */
    public static function wrapperClasses(array $values): array
    {
        $margins = self::classesForSides('margin', $values['margin'] ?? []);
        $hasBothSides = count(preg_grep('/^m[lr]-/', $margins) ?: []) === 2;
        $isInGroup = ($values['parentEditor'] ?? null) === GroupData::ITEMS_EDITOR;

        return [
            ...self::classesForSides('padding', $values['padding'] ?? []),
            ...($hasBothSides || $isInGroup ? [] : ['mx-auto']),
            ...$margins,
        ];
    }

    /**
     * Reads `{prefix}_{family}_{side}` inputs for every side of a spacing family.
     *
     * @param  callable(string): mixed  $input
     * @return array{top: mixed, right: mixed, bottom: mixed, left: mixed}
     */
    public static function sideValues(callable $input, string $prefix, string $family): array
    {
        $values = [];

        foreach (array_keys(self::sidesFor($family)) as $side) {
            $values[$side] = $input($prefix.'_'.$family.'_'.$side);
        }

        return $values;
    }

    /**
     * @param  callable(string): mixed  $input
     * @return array<int, string>
     */
    public static function classesFromInput(callable $input, string $prefix): array
    {
        return [
            ...self::classesForSides('padding', self::sideValues($input, $prefix, 'padding')),
            ...self::classesForSides('margin', self::sideValues($input, $prefix, 'margin')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function rulesForSides(string $prefix, string $family): array
    {
        $rules = [];

        foreach (self::sidesFor($family) as $side => $utility) {
            $rules[$prefix.'_'.$family.'_'.$side] = self::rule($utility);
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private static function sidesFor(string $family): array
    {
        return match ($family) {
            'padding' => self::PADDING_SIDES,
            'margin' => self::MARGIN_SIDES,
            default => throw new \InvalidArgumentException("Unsupported spacing family [$family]"),
        };
    }
}

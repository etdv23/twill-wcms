<?php

namespace Etdv\Wcms\Twill\Components\Support;

use Illuminate\Validation\Rule;

/**
 * Responsive column counts (`grid-cols`) and column spans (`col-span`), from 1 to 12 per breakpoint.
 */
final class Columns
{
    public const COUNTS = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'];

    public const COUNT_UTILITY = 'grid-cols';

    public const SPAN_UTILITY = 'col-span';

    /** Shared by counts and spans, so a new Grid column fills a row of a new Grid. */
    public const DEFAULTS = ['mobile' => '1', 'tablet' => '12', 'desktop' => '12'];

    /** Written out in full because Tailwind reads class names from this source. */
    private const CLASSES = [
        'grid-cols' => [
            'mobile' => [
                'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4', 'grid-cols-5', 'grid-cols-6',
                'grid-cols-7', 'grid-cols-8', 'grid-cols-9', 'grid-cols-10', 'grid-cols-11', 'grid-cols-12',
            ],
            'tablet' => [
                'md:grid-cols-1', 'md:grid-cols-2', 'md:grid-cols-3', 'md:grid-cols-4', 'md:grid-cols-5', 'md:grid-cols-6',
                'md:grid-cols-7', 'md:grid-cols-8', 'md:grid-cols-9', 'md:grid-cols-10', 'md:grid-cols-11', 'md:grid-cols-12',
            ],
            'desktop' => [
                'lg:grid-cols-1', 'lg:grid-cols-2', 'lg:grid-cols-3', 'lg:grid-cols-4', 'lg:grid-cols-5', 'lg:grid-cols-6',
                'lg:grid-cols-7', 'lg:grid-cols-8', 'lg:grid-cols-9', 'lg:grid-cols-10', 'lg:grid-cols-11', 'lg:grid-cols-12',
            ],
        ],
        'col-span' => [
            'mobile' => [
                'col-span-1', 'col-span-2', 'col-span-3', 'col-span-4', 'col-span-5', 'col-span-6',
                'col-span-7', 'col-span-8', 'col-span-9', 'col-span-10', 'col-span-11', 'col-span-12',
            ],
            'tablet' => [
                'md:col-span-1', 'md:col-span-2', 'md:col-span-3', 'md:col-span-4', 'md:col-span-5', 'md:col-span-6',
                'md:col-span-7', 'md:col-span-8', 'md:col-span-9', 'md:col-span-10', 'md:col-span-11', 'md:col-span-12',
            ],
            'desktop' => [
                'lg:col-span-1', 'lg:col-span-2', 'lg:col-span-3', 'lg:col-span-4', 'lg:col-span-5', 'lg:col-span-6',
                'lg:col-span-7', 'lg:col-span-8', 'lg:col-span-9', 'lg:col-span-10', 'lg:col-span-11', 'lg:col-span-12',
            ],
        ],
    ];

    private const VARIANTS = [
        'mobile' => '',
        'tablet' => 'md:',
        'desktop' => 'lg:',
    ];

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(string $utility, string $breakpoint): array
    {
        return array_map(
            fn (string $class, string $label): array => ['value' => $class, 'label' => $label],
            self::classes($utility, $breakpoint),
            self::COUNTS,
        );
    }

    /**
     * @return array<int, string>
     */
    public static function classes(string $utility, string $breakpoint): array
    {
        return self::CLASSES[$utility][$breakpoint]
            ?? throw new \InvalidArgumentException("Unsupported column utility or breakpoint [$utility, $breakpoint]");
    }

    /**
     * @return array<int, mixed>
     */
    public static function rule(string $utility, string $breakpoint): array
    {
        return ['nullable', Rule::in([...self::classes($utility, $breakpoint), ...self::COUNTS])];
    }

    public static function defaultClass(string $utility, string $breakpoint): string
    {
        return self::classes($utility, $breakpoint)[(int) self::DEFAULTS[$breakpoint] - 1];
    }

    public static function classFor(string $utility, string $breakpoint, mixed $value): string
    {
        $classes = self::classes($utility, $breakpoint);
        $value = is_int($value) ? (string) $value : $value;

        if (is_string($value)) {
            foreach ([$value, self::VARIANTS[$breakpoint].$utility.'-'.$value] as $candidate) {
                if (in_array($candidate, $classes, true)) {
                    return $candidate;
                }
            }
        }

        return self::defaultClass($utility, $breakpoint);
    }
}

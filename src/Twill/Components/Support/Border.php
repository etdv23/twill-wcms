<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class Border
{
    public const RADII = [
        'none' => ['label' => 'None', 'class' => 'rounded-none'],
        'xs' => ['label' => 'XS', 'class' => 'rounded-xs'],
        'sm' => ['label' => 'SM', 'class' => 'rounded-sm'],
        'md' => ['label' => 'MD', 'class' => 'rounded-md'],
        'lg' => ['label' => 'LG', 'class' => 'rounded-lg'],
        'xl' => ['label' => 'XL', 'class' => 'rounded-xl'],
        '2xl' => ['label' => '2XL', 'class' => 'rounded-2xl'],
        '3xl' => ['label' => '3XL', 'class' => 'rounded-3xl'],
    ];

    private const OPTIONS = [
        'style' => [
            'none' => ['label' => 'None', 'class' => null],
            'solid' => ['label' => 'Solid', 'class' => 'border-solid'],
            'dashed' => ['label' => 'Dashed', 'class' => 'border-dashed'],
            'dotted' => ['label' => 'Dotted', 'class' => 'border-dotted'],
            'double' => ['label' => 'Double', 'class' => 'border-double'],
        ],
        'width' => [
            '1' => ['label' => '1px', 'class' => 'border'],
            '2' => ['label' => '2px', 'class' => 'border-2'],
            '4' => ['label' => '4px', 'class' => 'border-4'],
            '8' => ['label' => '8px', 'class' => 'border-8'],
        ],
        'radius' => self::RADII,
    ];

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(string $setting): array
    {
        return BlockPresentation::options(self::settings($setting));
    }

    /**
     * @return array<string, string|array<int, string>>
     */
    public static function rules(string $prefix): array
    {
        return [
            $prefix.'_border_style' => self::rule('style'),
            $prefix.'_border_width' => self::rule('width'),
            $prefix.'_border_radius' => self::rule('radius'),
            $prefix.'_border_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
        ];
    }

    /**
     * @param  array{style?: mixed, width?: mixed, radius?: mixed, color?: mixed}  $values
     * @return array{classes: array<int, string>, style: ?string}
     */
    public static function prepare(array $values): array
    {
        $style = self::option('style', $values['style'] ?? null, 'none');
        $width = self::option('width', $values['width'] ?? null, '1');
        $radius = self::option('radius', $values['radius'] ?? null, 'none');
        $classes = [self::classFor('radius', $radius)];
        $borderColorStyle = null;

        if ($style !== 'none') {
            array_unshift(
                $classes,
                self::classFor('style', $style),
                self::classFor('width', $width),
            );

            $color = $values['color'] ?? null;
            if (is_string($color) && preg_match('/^#[0-9a-f]{6}$/iD', $color)) {
                $borderColorStyle = 'border-color: '.strtoupper($color);
            }
        }

        return [
            'classes' => $classes,
            'style' => $borderColorStyle,
        ];
    }

    /**
     * @return array<string, array{label: string, class: ?string}>
     */
    private static function settings(string $setting): array
    {
        return self::OPTIONS[$setting] ?? throw new \InvalidArgumentException("Unsupported border setting [$setting]");
    }

    private static function rule(string $setting): string
    {
        return 'nullable|in:'.implode(',', array_keys(self::settings($setting)));
    }

    private static function option(string $setting, mixed $value, string $default): string
    {
        return BlockPresentation::choice(
            is_int($value) ? (string) $value : $value,
            array_map('strval', array_keys(self::settings($setting))),
            $default,
        );
    }

    private static function classFor(string $setting, string $value): string
    {
        return self::settings($setting)[$value]['class']
            ?? throw new \LogicException("Border setting [$setting] value [$value] does not have a class");
    }
}

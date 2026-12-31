<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Models\Block as BlockModel;
use A17\Twill\Services\Blocks\Block as RenderedBlock;

final class Gradient
{
    private const DIRECTIONS = [
        'top-bottom' => 'to bottom',
        'left-right' => 'to right',
        'top-left-bottom-right' => 'to bottom right',
        'top-right-bottom-left' => 'to bottom left',
    ];

    public static function normalize(iterable $items, string $direction = 'top-bottom'): ?string
    {
        $colors = [];

        foreach ($items as $item) {
            $color = self::value($item);

            if (is_string($color) && preg_match('/^#[0-9a-f]{6}$/iD', $color)) {
                $colors[] = strtoupper($color);
            }

            if (count($colors) === 4) {
                break;
            }
        }

        if (count($colors) < 2) {
            return null;
        }

        $direction = self::DIRECTIONS[$direction] ?? self::DIRECTIONS['top-bottom'];
        $last = count($colors) - 1;
        $stops = array_map(
            fn (string $color, int $index): string => $color.' '.self::percentage(($index / $last) * 100).'%',
            $colors,
            array_keys($colors),
        );

        return 'linear-gradient('.$direction.', '.implode(', ', $stops).')';
    }

    private static function value(mixed $item): mixed
    {
        if ($item instanceof BlockModel) {
            return $item->input('color');
        }

        if ($item instanceof RenderedBlock) {
            return $item->block()?->input('color');
        }

        return is_array($item) ? ($item['color'] ?? null) : null;
    }

    private static function percentage(float $percentage): string
    {
        return rtrim(rtrim(number_format($percentage, 4, '.', ''), '0'), '.');
    }
}

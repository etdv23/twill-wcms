<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField\Traits;

use Etdv\Wcms\Twill\Components\Blocks\Grid;
use Etdv\Wcms\Twill\Components\Support\GroupData;
use Etdv\Wcms\Twill\Components\Support\Spacing;

trait HasLayoutSpacing
{
    public function getSpacingOptions(string $utility): array
    {
        return Spacing::options($utility);
    }

    public function getAlignmentOptions(): array
    {
        return self::labelled(Grid::ALIGNMENTS, ['start' => 'Start', 'center' => 'Center', 'stretch' => 'Stretch']);
    }

    public function getDistributionOptions(): array
    {
        return self::labelled(GroupData::DISTRIBUTIONS, [
            'start' => 'Start',
            'center' => 'Center',
            'end' => 'End',
            'between' => 'Space between',
            'around' => 'Space around',
            'evenly' => 'Space evenly',
        ]);
    }

    /**
     * @param  array<string, string>  $classes
     * @param  array<string, string>  $labels
     * @return array<int, array{value: string, label: string}>
     */
    private static function labelled(array $classes, array $labels): array
    {
        return array_map(
            fn (string $value): array => ['value' => $value, 'label' => $labels[$value]],
            array_keys($classes),
        );
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField\Traits;

use Etdv\Wcms\Twill\Components\Support\Columns;

trait HasColumns
{
    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function getColumnOptions(string $breakpoint): array
    {
        return Columns::options(Columns::COUNT_UTILITY, $breakpoint);
    }

    public function getColumnDefault(string $breakpoint): string
    {
        return Columns::defaultClass(Columns::COUNT_UTILITY, $breakpoint);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function getSpanOptions(string $breakpoint): array
    {
        return Columns::options(Columns::SPAN_UTILITY, $breakpoint);
    }

    public function getSpanDefault(string $breakpoint): string
    {
        return Columns::defaultClass(Columns::SPAN_UTILITY, $breakpoint);
    }
}

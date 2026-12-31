<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField\Traits;

trait HasBackgroundOptions
{
    public function getBackgroundModeOptions(): array
    {
        return [
            ['value' => 'none', 'label' => 'None'],
            ['value' => 'solid', 'label' => 'Solid color'],
            ['value' => 'gradient', 'label' => 'Gradient'],
            ['value' => 'image', 'label' => 'Background image'],
        ];
    }

    public function getTextThemeOptions(): array
    {
        return [
            ['value' => 'dark', 'label' => 'Dark'],
            ['value' => 'light', 'label' => 'Light'],
        ];
    }

    public function getGradientDirectionOptions(): array
    {
        return [
            ['value' => 'top-bottom', 'label' => 'Top to bottom'],
            ['value' => 'left-right', 'label' => 'Left to right'],
            ['value' => 'top-left-bottom-right', 'label' => 'Top left to bottom right'],
            ['value' => 'top-right-bottom-left', 'label' => 'Top right to bottom left'],
        ];
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField\Traits;

use Etdv\Wcms\Twill\Components\Support\Border;

trait HasBorderOptions
{
    public function getBorderStyleOptions(): array
    {
        return Border::options('style');
    }

    public function getBorderWidthOptions(): array
    {
        return Border::options('width');
    }

    public function getBorderRadiusOptions(): array
    {
        return Border::options('radius');
    }
}

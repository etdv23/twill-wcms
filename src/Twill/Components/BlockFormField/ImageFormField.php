<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Medias;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class ImageFormField extends BaseFormField
{
    use HasLayoutSpacing;

    public static function make(): static
    {
        return new static(component: Medias::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.image', ['block' => $this]);
    }
}

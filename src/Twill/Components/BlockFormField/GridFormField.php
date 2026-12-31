<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Input;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasColumns;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class GridFormField extends BaseFormField
{
    use HasColumns, HasLayoutSpacing;

    public static function make(): static
    {
        return new static(component: Input::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.grid', [
            'block' => $this,
        ]);
    }
}

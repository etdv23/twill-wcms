<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Input;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasBackgroundOptions;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasBorderOptions;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class GroupFormField extends BaseFormField
{
    use HasBackgroundOptions;
    use HasBorderOptions;
    use HasLayoutSpacing;

    public static function make(): static
    {
        return new static(component: Input::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.group', [
            'block' => $this,
        ]);
    }

    public function getLayoutOptions(): array
    {
        return [
            ['value' => 'stack', 'label' => 'Stacked'],
            ['value' => 'row', 'label' => 'Row (from tablet)'],
        ];
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Repeater;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\ButtonsGroupData;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class ButtonsGroupFormField extends BaseFormField
{
    use HasLayoutSpacing;

    public static function make(): static
    {
        return new static(component: Repeater::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.buttons-group', ['block' => $this]);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getAlignmentOptions(): array
    {
        return BlockPresentation::options(ButtonsGroupData::ALIGNMENTS);
    }
}

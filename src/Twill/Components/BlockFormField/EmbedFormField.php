<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Input;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\EmbedData;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class EmbedFormField extends BaseFormField
{
    use HasLayoutSpacing;

    public static function make(): static
    {
        return new static(component: Input::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.embed', ['block' => $this]);
    }

    /** @return list<array{value: string, label: string}> */
    public function getAlignmentOptions(): array
    {
        return BlockPresentation::options(EmbedData::ALIGNMENTS);
    }
}

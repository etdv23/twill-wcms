<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Input;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Etdv\Wcms\Twill\Components\Blocks\Accordion;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class AccordionFormField extends BaseFormField
{
    use HasLayoutSpacing;

    public static function make(): static
    {
        return new static(component: Input::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.accordion', ['block' => $this]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function getHeadingLevelOptions(): array
    {
        return array_map(
            fn (string $level): array => ['value' => $level, 'label' => 'Heading '.substr($level, 1)],
            Accordion::HEADING_LEVELS,
        );
    }
}

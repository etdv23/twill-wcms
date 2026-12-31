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
class BannerFormField extends BaseFormField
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
        return view('twill-wcms::admin.partials.blocks.banner', [
            'block' => $this,
        ]);
    }

    public function getPresetOptions(): array
    {
        return [
            ['value' => 'banner', 'label' => 'Banner'],
            ['value' => 'hero', 'label' => 'Hero'],
        ];
    }

    public function getContentAlignmentOptions(): array
    {
        return [
            ['value' => 'left', 'label' => 'Left'],
            ['value' => 'center', 'label' => 'Center'],
            ['value' => 'right', 'label' => 'Right'],
        ];
    }

    public function getImagePositionOptions(): array
    {
        return [
            ['value' => 'left', 'label' => 'Left'],
            ['value' => 'right', 'label' => 'Right'],
        ];
    }

    public function getHeadingLevelOptions(): array
    {
        return [
            ['value' => 'h1', 'label' => 'Heading 1'],
            ['value' => 'h2', 'label' => 'Heading 2'],
            ['value' => 'h3', 'label' => 'Heading 3'],
        ];
    }
}

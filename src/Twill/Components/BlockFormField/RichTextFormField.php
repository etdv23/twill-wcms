<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Components\Fields\ImageWysiwyg;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class RichTextFormField extends BaseFormField
{
    public static function make(): static
    {
        return new static(component: ImageWysiwyg::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.richtext', ['block' => $this]);
    }

    public function getToolbarOptions(): array
    {
        return [
            ['header' => [1, 2, 3, 4, 5, 6, false]],
            'bold',
            'italic',
            'underline',
            'strike',
            'blockquote',
            'ordered',
            'bullet',
            'hr',
            'link',
            'clean',
            'align',
            'image',
        ];
    }

    public function getEndpoints(): array
    {
        return app(LinkableModuleRegistry::class)->browserEndpoints();
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\RichTextFormField;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Illuminate\Contracts\View\View;

class RichText extends TwillBlockComponent
{
    use HasSpacing;

    public static function getBlockIdentifier(): string
    {
        return 'text';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'text';
    }

    public function getForm(): Form
    {
        return Form::make([RichTextFormField::make()]);
    }

    /**
     * Centred only directly on the page: the text has a maximum width, so inside another block it stays
     * aligned with its neighbours.
     */
    public function render(): View
    {
        return view('twill-wcms::site.blocks.richtext', [
            'centering' => $this->parentEditor() === null ? 'mx-auto' : '',
        ]);
    }
}

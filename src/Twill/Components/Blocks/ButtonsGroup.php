<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\ButtonsGroupFormField;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\ButtonsGroupData;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class ButtonsGroup extends TwillBlockComponent
{
    use HasSpacing;

    public static function getBlockIdentifier(): string
    {
        return 'buttons-group';
    }

    public static function getBlockTitle(): string
    {
        return 'Buttons Group';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'b-button';
    }

    public function getForm(): Form
    {
        return Form::make([ButtonsGroupFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            'buttons_group_alignment' => ['nullable', Rule::in(array_keys(ButtonsGroupData::ALIGNMENTS))],
            ...Spacing::rulesForSides('buttons_group', 'padding'),
            ...Spacing::rulesForSides('buttons_group', 'margin'),
        ];
    }

    public function render(): View
    {
        return view('twill-wcms::site.blocks.buttons-group', ButtonsGroupData::prepare([
            'alignment' => $this->input('buttons_group_alignment'),
            'anchor' => $this->input('buttons_group_anchor'),
            'classes' => $this->input('buttons_group_html_classes'),
            ...$this->spacingValues('buttons_group'),
        ], BlockPresentation::children($this->renderData, ButtonsGroupData::BUTTONS_FIELD)));
    }
}

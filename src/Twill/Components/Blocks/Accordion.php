<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\AccordionFormField;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class Accordion extends TwillBlockComponent
{
    use HasSpacing;

    public const HEADING_LEVELS = ['h2', 'h3', 'h4'];

    public static function getBlockIdentifier(): string
    {
        return 'accordion';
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
        return Form::make([AccordionFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            ...Spacing::rulesForSides('accordion', 'padding'),
            ...Spacing::rulesForSides('accordion', 'margin'),
            'accordion_heading_level' => ['nullable', Rule::in(self::HEADING_LEVELS)],
        ];
    }

    public function render(): View
    {
        return view('twill-wcms::site.blocks.accordion', [
            'groupId' => BlockPresentation::instanceId($this->block, 'accordion'),
            'heading' => BlockPresentation::choice($this->input('accordion_heading_level'), self::HEADING_LEVELS, 'h2'),
            'anchor' => BlockPresentation::anchor($this->input('accordion_anchor')),
            'classes' => implode(' ', [
                'wcms-block twill-block-accordion',
                ...Spacing::wrapperClasses($this->spacingValues('accordion')),
                ...BlockPresentation::additionalClasses($this->input('accordion_html_classes')),
            ]),
            'items' => BlockPresentation::children($this->renderData, 'accordion_items')->pluck('renderData'),
        ]);
    }
}

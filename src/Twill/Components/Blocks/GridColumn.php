<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\GridColumnFormField;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\Columns;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

/**
 * A column of a Grid. Block editors other than the Grid's must exclude it, because Twill offers every registered block.
 */
class GridColumn extends TwillBlockComponent
{
    public const ALIGNMENTS = [
        'inherit' => 'self-auto',
        'start' => 'self-start',
        'center' => 'self-center',
        'stretch' => 'self-stretch',
    ];

    public static function getBlockIdentifier(): string
    {
        return 'grid-column';
    }

    public static function getBlockTitle(): string
    {
        return 'Grid column';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'b-grid';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'anchor';
    }

    public function getForm(): Form
    {
        return Form::make([GridColumnFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            'mobile_span' => Columns::rule(Columns::SPAN_UTILITY, 'mobile'),
            'tablet_span' => Columns::rule(Columns::SPAN_UTILITY, 'tablet'),
            'desktop_span' => Columns::rule(Columns::SPAN_UTILITY, 'desktop'),
            'alignment' => ['nullable', Rule::in(array_keys(self::ALIGNMENTS))],
            ...Spacing::rulesForSides('grid_column', 'padding'),
            ...Spacing::rulesForSides('grid_column', 'margin'),
        ];
    }

    public function render(): View
    {
        return view('twill-wcms::site.blocks.grid-column', [
            'anchor' => BlockPresentation::anchor($this->input('anchor')),
            'classes' => implode(' ', [
                'twill-block-grid-column',
                Columns::classFor(Columns::SPAN_UTILITY, 'mobile', $this->input('mobile_span')),
                Columns::classFor(Columns::SPAN_UTILITY, 'tablet', $this->input('tablet_span')),
                Columns::classFor(Columns::SPAN_UTILITY, 'desktop', $this->input('desktop_span')),
                ...Spacing::classesFromInput($this->input(...), 'grid_column'),
                self::ALIGNMENTS[BlockPresentation::choice($this->input('alignment'), array_keys(self::ALIGNMENTS), 'inherit')],
                ...BlockPresentation::additionalClasses($this->input('html_classes')),
            ]),
        ]);
    }
}

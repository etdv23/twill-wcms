<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\GridFormField;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\Columns;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class Grid extends TwillBlockComponent
{
    use HasSpacing;

    public const ALIGNMENTS = ['start' => 'items-start', 'center' => 'items-center', 'stretch' => 'items-stretch'];

    public const DEFAULT_GAP = 'gap-6';

    public static function getBlockIdentifier(): string
    {
        return 'grid';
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
        return Form::make([GridFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            'mobile_columns' => Columns::rule(Columns::COUNT_UTILITY, 'mobile'),
            'tablet_columns' => Columns::rule(Columns::COUNT_UTILITY, 'tablet'),
            'desktop_columns' => Columns::rule(Columns::COUNT_UTILITY, 'desktop'),
            'gap' => Spacing::rule('gap'),
            'alignment' => ['nullable', Rule::in(array_keys(self::ALIGNMENTS))],
            ...Spacing::rulesForSides('grid', 'padding'),
            ...Spacing::rulesForSides('grid', 'margin'),
        ];
    }

    public function render(): View
    {
        return view('twill-wcms::site.blocks.grid', [
            'anchor' => BlockPresentation::anchor($this->input('anchor')),
            'classes' => trim(implode(' ', [
                'twill-block-grid grid',
                Columns::classFor(Columns::COUNT_UTILITY, 'mobile', $this->input('mobile_columns')),
                Columns::classFor(Columns::COUNT_UTILITY, 'tablet', $this->input('tablet_columns')),
                Columns::classFor(Columns::COUNT_UTILITY, 'desktop', $this->input('desktop_columns')),
                Spacing::classFor('gap', $this->input('gap'), self::DEFAULT_GAP),
                ...Spacing::wrapperClasses($this->spacingValues('grid')),
                self::ALIGNMENTS[BlockPresentation::choice($this->input('alignment'), array_keys(self::ALIGNMENTS), 'stretch')],
                ...BlockPresentation::additionalClasses($this->input('html_classes')),
            ])),
        ]);
    }
}

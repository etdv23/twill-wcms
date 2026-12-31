<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\GroupFormField;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\Border;
use Etdv\Wcms\Twill\Components\Support\GroupData;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class Group extends TwillBlockComponent
{
    use HasSpacing;

    public static function getBlockIdentifier(): string
    {
        return 'group';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'b-grid';
    }

    public static function getCrops(): array
    {
        return [
            'group_background_image' => config('twill-wcms.default_crops.image_media', []),
        ];
    }

    public function getForm(): Form
    {
        return Form::make([GroupFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            'layout' => ['nullable', Rule::in(GroupData::LAYOUTS)],
            'gap' => Spacing::rule('gap'),
            'distribution' => ['nullable', Rule::in(array_keys(GroupData::DISTRIBUTIONS))],
            'group_background_mode' => 'nullable|in:none,solid,gradient,image',
            'group_background_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'group_text_theme' => 'nullable|in:dark,light',
            'group_gradient_direction' => 'nullable|in:top-bottom,left-right,top-left-bottom-right,top-right-bottom-left',
            ...Spacing::rulesForSides('group', 'padding'),
            ...Spacing::rulesForSides('group', 'margin'),
            ...Border::rules('group'),
        ];
    }

    public function render(): View
    {
        $hasBackgroundImage = $this->block->hasImage('group_background_image');

        return view('twill-wcms::site.blocks.group', GroupData::prepare(
            values: [
                'layout' => $this->input('layout'),
                'gap' => $this->input('gap'),
                'distribution' => $this->input('distribution'),
                'backgroundMode' => $this->input('group_background_mode'),
                'backgroundColor' => $this->input('group_background_color'),
                'theme' => $this->input('group_text_theme'),
                'gradientDirection' => $this->input('group_gradient_direction'),
                ...$this->spacingValues('group'),
                'border' => [
                    'style' => $this->input('group_border_style'),
                    'width' => $this->input('group_border_width'),
                    'radius' => $this->input('group_border_radius'),
                    'color' => $this->input('group_border_color'),
                ],
                'anchor' => $this->input('anchor'),
                'additionalClasses' => $this->input('html_classes'),
            ],
            gradientItems: BlockPresentation::children($this->renderData, 'group_gradient_colors'),
            backgroundImage: $hasBackgroundImage ? $this->block->image('group_background_image') : null,
        ));
    }
}

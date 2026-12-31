<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\BannerFormField;
use Etdv\Wcms\Twill\Components\Support\BannerData;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\Border;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;

class Banner extends TwillBlockComponent
{
    use HasSpacing;

    public static function getBlockIdentifier(): string
    {
        return 'banner';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'image';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'banner_title';
    }

    public static function getCrops(): array
    {
        $crops = config('twill-wcms.default_crops.image_media', []);

        return [
            'banner_side_image' => $crops,
            'banner_background_image' => $crops,
        ];
    }

    public function getForm(): Form
    {
        return Form::make([BannerFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            'banner_preset' => 'nullable|in:banner,hero',
            'banner_content_alignment' => 'nullable|in:left,center,right',
            'banner_image_position' => 'nullable|in:left,right',
            'banner_background_mode' => 'nullable|in:none,solid,gradient,image',
            'banner_background_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'banner_text_theme' => 'nullable|in:dark,light',
            'banner_gradient_direction' => 'nullable|in:top-bottom,left-right,top-left-bottom-right,top-right-bottom-left',
            ...Spacing::rulesForSides('banner', 'padding'),
            ...Spacing::rulesForSides('banner', 'margin'),
            'banner_heading_level' => 'nullable|in:h1,h2,h3',
            ...Border::rules('banner'),
        ];
    }

    public function render(): View
    {
        $hasSideImage = $this->block->hasImage('banner_side_image');
        $hasBackgroundImage = $this->block->hasImage('banner_background_image');

        return view('twill-wcms::site.blocks.banner', BannerData::prepare(
            values: [
                'locale' => app()->getLocale(),
                'surtitle' => $this->translatedInput('banner_surtitle'),
                'title' => $this->translatedInput('banner_title'),
                'subtitle' => $this->translatedInput('banner_subtitle'),
                'description' => $this->block->translatedWysiwyg('banner_description'),
                'preset' => $this->input('banner_preset'),
                'alignment' => $this->input('banner_content_alignment'),
                'imagePosition' => $this->input('banner_image_position'),
                'backgroundMode' => $this->input('banner_background_mode'),
                'backgroundColor' => $this->input('banner_background_color'),
                'theme' => $this->input('banner_text_theme'),
                'gradientDirection' => $this->input('banner_gradient_direction'),
                ...$this->spacingValues('banner'),
                'border' => [
                    'style' => $this->input('banner_border_style'),
                    'width' => $this->input('banner_border_width'),
                    'radius' => $this->input('banner_border_radius'),
                    'color' => $this->input('banner_border_color'),
                ],
                'anchor' => $this->input('banner_anchor'),
                'additionalClasses' => $this->input('banner_html_classes'),
                'heading' => $this->input('banner_heading_level'),
            ],
            buttonItems: BlockPresentation::children($this->renderData, 'banner_buttons'),
            gradientItems: BlockPresentation::children($this->renderData, 'banner_gradient_colors'),
            sideImage: $hasSideImage ? [
                'source' => $this->block->image('banner_side_image'),
                'alt' => $this->block->imageAltText('banner_side_image'),
            ] : null,
            backgroundImage: $hasBackgroundImage ? $this->block->image('banner_background_image') : null,
        ));
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Models\Media;
use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\GalleryFormField;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\GalleryData;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;

class Gallery extends TwillBlockComponent
{
    use HasSpacing;

    public const IMAGE_ROLE = 'gallery_images';

    public const DISPLAY_WIDTH = 1200;

    public const FULL_WIDTH = 2400;

    public static function getBlockIdentifier(): string
    {
        return 'gallery';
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
        return 'gallery_title';
    }

    public static function getCrops(): array
    {
        return [
            self::IMAGE_ROLE => config('twill-wcms.default_crops.image_media', []),
        ];
    }

    public function getForm(): Form
    {
        return Form::make([GalleryFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            ...Spacing::rulesForSides('gallery', 'padding'),
            ...Spacing::rulesForSides('gallery', 'margin'),
        ];
    }

    public function render(): View
    {
        $instanceId = BlockPresentation::instanceId($this->block, 'gallery');

        return view('twill-wcms::site.blocks.gallery', [
            ...GalleryData::prepare([
                'title' => $this->translatedInput('gallery_title'),
                'description' => $this->translatedInput('gallery_description'),
                'presentation' => $this->input('gallery_presentation'),
                'showControls' => $this->input('gallery_show_controls'),
                'showIndicators' => $this->input('gallery_show_indicators'),
                'anchor' => $this->input('gallery_anchor'),
                'classes' => $this->input('gallery_html_classes'),
                ...$this->spacingValues('gallery'),
            ], $this->images()),
            'instanceId' => $instanceId,
        ]);
    }

    /**
     * Read media directly: Twill 3.6's `imagesAsArrays()` fails when video metadata is absent.
     *
     * @return array<int, array<string, mixed>>
     */
    private function images(): array
    {
        $block = $this->block;
        $images = [];

        foreach ($block->medias as $media) {
            $pivot = $media->getRelation('pivot');

            if (! $media instanceof Media || $pivot->role !== self::IMAGE_ROLE || $pivot->crop !== 'default') {
                continue;
            }

            $images[] = [
                'src' => $block->image(self::IMAGE_ROLE, 'default', ['w' => self::DISPLAY_WIDTH], false, false, $media),
                'full' => $block->image(self::IMAGE_ROLE, 'default', ['w' => self::FULL_WIDTH], false, false, $media),
                'alt' => $block->imageAltText(self::IMAGE_ROLE, $media),
                'caption' => $block->imageCaption(self::IMAGE_ROLE, $media),
                'width' => $pivot->crop_w ?? $media->getAttribute('width'),
                'height' => $pivot->crop_h ?? $media->getAttribute('height'),
            ];
        }

        return $images;
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\ImageFormField;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;

class Image extends TwillBlockComponent
{
    use HasSpacing;

    public static function getBlockIdentifier(): string
    {
        return 'image';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'text';
    }

    public static function getCrops(): array
    {
        return config('twill-wcms.default_crops', []);
    }

    public function getForm(): Form
    {
        return Form::make([ImageFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            ...Spacing::rulesForSides('image', 'padding'),
            ...Spacing::rulesForSides('image', 'margin'),
        ];
    }

    public function render(): View
    {
        $caption = $this->translatedInput('image_caption');
        $caption = is_string($caption) ? trim($caption) : '';
        $hasCaption = BlockPresentation::hasReadableText($caption);
        $wrapperClasses = [
            'wcms-block block-image twill-block-image w-full',
            ...Spacing::wrapperClasses($this->spacingValues('image')),
        ];
        $width = $this->dimension($this->input('image_width'));
        $height = $this->dimension($this->input('image_height'));
        $imageStyles = [];
        if ($width !== null) {
            $imageStyles[] = 'width: '.$width;
        }
        if ($height !== null) {
            $imageStyles[] = 'height: '.$height;
        }
        $hasImage = $this->block->hasImage('image_media');

        return view('twill-wcms::site.blocks.image', [
            'caption' => $caption,
            'hasCaption' => $hasCaption,
            'hasImage' => $hasImage,
            'imageSource' => $hasImage ? $this->block->image('image_media') : null,
            'imageAlt' => $hasImage ? $this->block->imageAltText('image_media') : null,
            'width' => $width,
            'height' => $height,
            'wrapperClasses' => implode(' ', $wrapperClasses),
            'figureClasses' => 'block mx-auto',
            'imageClasses' => implode(' ', ['block max-w-full w-auto h-auto mx-auto', $hasCaption ? 'mb-2' : '']),
            'imageStyle' => implode('; ', $imageStyles),
        ]);
    }

    private function dimension(mixed $value): ?string
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/^[0-9]+$/D', (string) $value)) {
            return null;
        }

        $value = ltrim((string) $value, '0');

        return $value === '' ? null : $value.'px';
    }
}

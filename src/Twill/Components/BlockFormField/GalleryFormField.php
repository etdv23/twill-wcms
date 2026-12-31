<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Medias;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Etdv\Wcms\Twill\Components\Support\GalleryData;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class GalleryFormField extends BaseFormField
{
    use HasLayoutSpacing;

    public const DESCRIPTION_TOOLBAR = ['bold', 'italic', 'underline', 'link', 'bullet', 'ordered'];

    public static function make(): static
    {
        return new static(component: Medias::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.gallery', ['block' => $this]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function getPresentationOptions(): array
    {
        return array_map(
            fn (string $presentation): array => ['value' => $presentation, 'label' => ucfirst($presentation)],
            GalleryData::PRESENTATIONS,
        );
    }

    /**
     * @return array<int, string>
     */
    public function getDescriptionToolbar(): array
    {
        return self::DESCRIPTION_TOOLBAR;
    }
}

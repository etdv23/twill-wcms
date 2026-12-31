<?php

namespace Etdv\Wcms\Twill\Components\BlockFormField;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\View\Components\Fields\Browser;
use Etdv\Wcms\Twill\Components\BlockFormField\Traits\HasLayoutSpacing;
use Etdv\Wcms\Twill\Components\Support\PostsArchiveData;
use Illuminate\Contracts\View\View;

/**
 * @phpstan-consistent-constructor
 */
class PostsArchiveFormField extends BaseFormField
{
    use HasLayoutSpacing;

    public static function make(): static
    {
        return new static(component: Browser::class);
    }

    public function render(): View
    {
        return view('twill-wcms::admin.partials.blocks.posts-archive', ['block' => $this]);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getSourceOptions(): array
    {
        return array_map(
            fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys(PostsArchiveData::SOURCES),
            array_values(PostsArchiveData::SOURCES),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getLayoutOptions(): array
    {
        return array_map(
            fn (string $value, array $layout): array => ['value' => $value, 'label' => $layout['label']],
            array_keys(PostsArchiveData::LAYOUTS),
            array_values(PostsArchiveData::LAYOUTS),
        );
    }

    /**
     * @return array<int, string>
     */
    public function getDescriptionToolbar(): array
    {
        return GalleryFormField::DESCRIPTION_TOOLBAR;
    }
}

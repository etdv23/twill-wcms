<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostsArchiveQuery;
use Etdv\Wcms\Twill\Components\BlockFormField\PostsArchiveFormField;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\PostsArchiveData;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class PostsArchive extends TwillBlockComponent
{
    use HasSpacing;

    public const IMAGE_WIDTH = 800;

    public static function getBlockIdentifier(): string
    {
        return 'posts-archive';
    }

    public static function getBlockTitle(): string
    {
        return 'Posts Archive';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'b-text-img';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'posts_archive_title';
    }

    public function getForm(): Form
    {
        return Form::make([PostsArchiveFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            'posts_archive_layout' => ['nullable', Rule::in(array_keys(PostsArchiveData::LAYOUTS))],
            ...Spacing::rulesForSides('posts_archive', 'padding'),
            ...Spacing::rulesForSides('posts_archive', 'margin'),
        ];
    }

    public function render(): View
    {
        return view('twill-wcms::site.blocks.posts-archive', PostsArchiveData::prepare([
            'layout' => $this->input('posts_archive_layout'),
            'title' => $this->translatedInput('posts_archive_title'),
            'description' => $this->translatedInput('posts_archive_description'),
            'anchor' => $this->input('posts_archive_anchor'),
            'classes' => $this->input('posts_archive_html_classes'),
            ...$this->spacingValues('posts_archive'),
        ], $this->cards()));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function cards(): array
    {
        $locale = app()->getLocale();
        $count = $this->input('posts_archive_count');
        $posts = match (PostsArchiveData::source($this->input('posts_archive_source'))) {
            PostsArchiveData::SOURCE_CATEGORY => PostsArchiveQuery::inCategory($this->block, PostsArchiveData::CATEGORY_FIELD, $count, $locale),
            PostsArchiveData::SOURCE_FEATURED => PostsArchiveQuery::featured($this->block, $count, $locale),
            default => PostsArchiveQuery::selected($this->block, PostsArchiveData::POSTS_FIELD, $locale),
        };

        return array_values($posts->map(static fn (Post $post): array => [
            'url' => $post->publicUrl($locale),
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'date' => $post->getAttribute('publish_start_date') ?? $post->getAttribute('created_at'),
            'image' => $post->hasImage('cover') ? $post->image('cover', 'default', ['w' => self::IMAGE_WIDTH]) : null,
            'imageAlt' => $post->hasImage('cover') ? $post->imageAltText('cover') : null,
        ])->all());
    }
}

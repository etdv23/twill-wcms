<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Models;

use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Contracts\TwillLinkableModel;
use A17\Twill\Models\Contracts\TwillSchedulableModel;
use A17\Twill\Models\Model;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostUrl;
use Etdv\Wcms\Twill\Models\Behaviors\HasMetadata;
use Etdv\Wcms\Twill\Models\Behaviors\HasTemplate;
use Etdv\Wcms\Twill\Templates\Templated;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string|null $title
 * @property string|null $excerpt
 * @property string|null $content
 * @property-read Collection<int, PostTranslation> $translations
 */
class Post extends Model implements Templated, TwillLinkableModel, TwillSchedulableModel
{
    use HasBlocks, HasMedias, HasMetadata, HasRevisions, HasSlug, HasTemplate, HasTranslation;

    public const AFTER_CONTENT_EDITOR = 'after_content';

    public const AFTER_CONTENT_BLOCKS = ['accordion', 'banner', 'image', 'group', 'grid', 'posts-archive', 'buttons-group', 'embed'];

    protected $fillable = [
        'published', 'featured', 'publish_start_date', 'publish_end_date', 'author', 'template', 'title', 'excerpt', 'content',
    ];

    protected $casts = ['published' => 'boolean', 'featured' => 'boolean'];

    public $translatedAttributes = ['title', 'excerpt', 'content'];

    public $slugAttributes = ['title'];

    public $mediasParams = [
        'cover' => ['default' => [['name' => 'default', 'ratio' => 16 / 9]]],
        '_seo_image' => ['default' => [['name' => 'default', 'ratio' => 1200 / 630]]],
    ];

    protected static function templateModule(): string
    {
        return 'posts';
    }

    /**
     * The edit link Twill shows for this Post when it is selected in a browser field.
     *
     * @return Attribute<?string, never>
     */
    protected function adminEditUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->exists ? moduleRoute('posts', '', 'edit', $this->getKey()) : null);
    }

    /**
     * @return BelongsToMany<PostCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PostCategory::class, 'post_post_category')->withPivot('position')->orderByPivot('position');
    }

    /**
     * @return BelongsToMany<PostTag, $this>
     */
    public function postTags(): BelongsToMany
    {
        return $this->belongsToMany(PostTag::class, 'post_post_tag');
    }

    public function mainCategory(): ?PostCategory
    {
        return $this->categories->first();
    }

    public function getFullUrl(): string
    {
        return $this->publicUrl(app()->getLocale()) ?? '';
    }

    public function publicUrl(string $locale): ?string
    {
        $now = now();
        if (! $this->published || $this->trashed() || ! $this->translate($locale, false)?->active
            || ($this->publish_start_date && $now->lt($this->publish_start_date))
            || ($this->publish_end_date && $now->gt($this->publish_end_date))) {
            return null;
        }

        $slug = $this->getActiveSlug($locale)?->slug;
        if (blank($slug)) {
            return null;
        }

        $prefix = PostUrl::prefix();

        return ($prefix === '' ? '' : '/'.$prefix).'/'.$slug;
    }
}

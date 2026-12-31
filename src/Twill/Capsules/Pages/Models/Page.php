<?php

namespace Etdv\Wcms\Twill\Capsules\Pages\Models;

use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasNesting;
use A17\Twill\Models\Behaviors\HasPosition;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Behaviors\Sortable;
use A17\Twill\Models\Model;
use Etdv\Wcms\Twill\Models\Behaviors\HasMetadata;
use Etdv\Wcms\Twill\Models\Behaviors\HasTemplate;
use Etdv\Wcms\Twill\Templates\Templated;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * @property string|null $title
 * @property string|null $excerpt
 * @property-read Collection<int, PageTranslation> $translations
 */
class Page extends Model implements Sortable, Templated
{
    use HasBlocks, HasMedias, HasMetadata, HasNesting, HasPosition, HasRevisions, HasSlug, HasTemplate, HasTranslation;

    protected $fillable = [
        'published',
        'title',
        'excerpt',
        'position',
        'publish_start_date',
        'publish_end_date',
        'parent_id',
        'public',
        'template',
    ];

    public $translatedAttributes = [
        'title',
        'excerpt',
    ];

    public $slugAttributes = [
        'title',
    ];

    public $mediasParams = [
        '_seo_image' => [
            'default' => [
                ['name' => 'default', 'ratio' => 1200 / 630],
            ],
        ],
    ];

    protected static function templateModule(): string
    {
        return 'pages';
    }

    /**
     * The edit link Twill shows for this Page when it is selected in a browser field.
     *
     * @return Attribute<?string, never>
     */
    protected function adminEditUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->exists ? moduleRoute('pages', '', 'edit', $this->getKey()) : null);
    }

    public static function urlPrefix(): string
    {
        return trim(config('twill-wcms.pages.url_prefix'), '/');
    }

    public function ancestorSlugPath(string $locale): ?string
    {
        if ($this->isRoot()) {
            return '';
        }

        $this->loadMissing('ancestors.slugs');
        $segments = $this->ancestors
            ->sortBy($this->getLftName())
            ->map(static fn (Page $page): string => trim($page->getSlug($locale), '/'));

        if ($segments->isEmpty() || $segments->containsStrict('')) {
            return null;
        }

        return $segments->implode('/');
    }

    public function permalinkPath(string $locale): ?string
    {
        $this->loadMissing('slugs');
        $slug = trim($this->getSlug($locale), '/');
        $ancestors = $this->ancestorSlugPath($locale);

        if ($ancestors === null || $slug === '') {
            return null;
        }

        $segments = array_filter([self::urlPrefix(), $ancestors, $slug], static fn (string $segment): bool => $segment !== '');

        return '/'.implode('/', $segments);
    }

    #[Override]
    public function getFullUrl(): string
    {
        $path = $this->permalinkPath(app()->getLocale());
        if ($path === null) {
            return '#';
        }

        $base = rtrim(config('app.url'), '/');
        if (blank(parse_url($base, PHP_URL_SCHEME))) {
            $base = request()->getScheme().'://'.$base;
        }

        return $base.$path;
    }
}

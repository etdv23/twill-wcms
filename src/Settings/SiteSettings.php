<?php

namespace Etdv\Wcms\Settings;

use A17\Twill\Models\AppSetting;
use A17\Twill\Models\Block;
use A17\Twill\Models\RelatedItem;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * Load sections, media and browser picks together on first use per request.
 * Reads tolerate missing rows because Twill creates them when an administrator opens the form.
 */
class SiteSettings
{
    public const ROLE_HOME = 'home';

    public const ROLE_NOT_FOUND = 'not_found';

    public const FALLBACK_HOME_SLUG = 'home';

    public const DEFAULT_TITLE_PATTERN = '{title} | {site}';

    public const DESCRIPTION_LIMIT = 160;

    /**
     * @var array<string, Block>|null
     */
    private ?array $sections = null;

    /**
     * @var array<string, Page|null>
     */
    private array $pages = [];

    public function siteName(): string
    {
        return $this->text(SiteSettingsSchema::SECTION_IDENTITY, SiteSettingsSchema::SITE_NAME)
            ?? (string) config('app.name');
    }

    public function tagline(): ?string
    {
        return $this->translatedText(SiteSettingsSchema::SECTION_IDENTITY, SiteSettingsSchema::TAGLINE);
    }

    public function logo(): ?SiteImage
    {
        return $this->image(SiteSettingsSchema::SECTION_IDENTITY, SiteSettingsSchema::LOGO);
    }

    public function favicon(): ?SiteFavicon
    {
        $block = $this->section(SiteSettingsSchema::SECTION_IDENTITY);
        if ($block === null || ! $block->hasImage(SiteSettingsSchema::FAVICON, 'square')) {
            return null;
        }

        $url = static fn (int $size): string => (string) $block->image(
            SiteSettingsSchema::FAVICON,
            'square',
            ['w' => $size, 'h' => $size, 'fit' => 'crop', 'fm' => 'png'],
        );

        return new SiteFavicon($url(SiteFavicon::ICON_SIZE), $url(SiteFavicon::APPLE_TOUCH_ICON_SIZE));
    }

    public function titlePattern(): string
    {
        return $this->text(SiteSettingsSchema::SECTION_SEO, SiteSettingsSchema::TITLE_PATTERN) ?? self::DEFAULT_TITLE_PATTERN;
    }

    public function defaultDescription(): ?string
    {
        return $this->translatedText(SiteSettingsSchema::SECTION_SEO, SiteSettingsSchema::DEFAULT_DESCRIPTION);
    }

    public function defaultShareImage(): ?SiteImage
    {
        return $this->image(SiteSettingsSchema::SECTION_SEO, SiteSettingsSchema::SHARE_IMAGE);
    }

    public function discourageIndexing(): bool
    {
        return (bool) $this->section(SiteSettingsSchema::SECTION_SEO)?->input(SiteSettingsSchema::DISCOURAGE_INDEXING);
    }

    public function robots(): ?string
    {
        return $this->discourageIndexing() ? SeoData::NOINDEX : null;
    }

    public function contact(): ContactDetails
    {
        $section = SiteSettingsSchema::SECTION_CONTACT;

        return new ContactDetails(
            email: $this->text($section, SiteSettingsSchema::EMAIL),
            phone: $this->text($section, SiteSettingsSchema::PHONE),
            address: $this->translatedText($section, SiteSettingsSchema::ADDRESS),
            openingHours: $this->translatedText($section, SiteSettingsSchema::OPENING_HOURS),
        );
    }

    public function copyright(): ?string
    {
        $line = $this->text(SiteSettingsSchema::SECTION_LEGAL, SiteSettingsSchema::COPYRIGHT);

        return $line === null ? null : str_replace('{year}', (string) now()->year, $line);
    }

    public function documentTitle(?string $title): string
    {
        $siteName = $this->siteName();
        if (blank($title)) {
            return $siteName;
        }

        return trim(strtr($this->titlePattern(), ['{title}' => (string) $title, '{site}' => $siteName]));
    }

    /**
     * Head metadata for a Page or Post: the entity's own SEO values first, then its title and excerpt,
     * then the site defaults.
     */
    public function seoFor(Page|Post $entity, ?string $canonicalUrl = null): SeoData
    {
        $seoTitle = $entity->metadataValue('_seo_title');
        $seoDescription = $entity->metadataValue('_seo_description');
        $title = filled($seoTitle) ? (string) $seoTitle : $entity->title;

        $description = collect([$seoDescription, $entity->excerpt])->first(static fn (mixed $value): bool => filled($value));
        $description = $description !== null ? self::plainDescription((string) $description) : null;

        $imageUrl = $entity->hasImage('_seo_image') ? $entity->image('_seo_image') : null;

        return $this->seo($title, $description, $imageUrl, $canonicalUrl);
    }

    public function seoForTitle(?string $title = null, ?string $canonicalUrl = null): SeoData
    {
        return $this->seo($title, null, null, $canonicalUrl);
    }

    /**
     * The configured home page when it is public in the current locale.
     */
    public function homePage(): ?Page
    {
        return $this->publicPage(SiteSettingsSchema::HOME_PAGE);
    }

    /** A configured but unavailable Page does not trigger the root-slug fallback. */
    public function homePageOrFallback(): ?Page
    {
        if ($this->configuredPageId(SiteSettingsSchema::HOME_PAGE) !== null) {
            return $this->homePage();
        }

        return $this->pages['fallback-home'] ??= $this->publicPages()
            ->forSlug(self::FALLBACK_HOME_SLUG)
            ->whereNull('parent_id')
            ->first();
    }

    public function isHomePage(Page $page): bool
    {
        $configured = $this->configuredPageId(SiteSettingsSchema::HOME_PAGE);
        if ($configured !== null) {
            return $page->getKey() === $configured;
        }

        return $page->isRoot() && $page->getSlug() === self::FALLBACK_HOME_SLUG;
    }

    /**
     * The configured not-found page when it is public in the current locale.
     */
    public function notFoundPage(): ?Page
    {
        return $this->publicPage(SiteSettingsSchema::NOT_FOUND_PAGE);
    }

    public function isNotFoundPage(Page $page): bool
    {
        return $page->getKey() === $this->configuredPageId(SiteSettingsSchema::NOT_FOUND_PAGE);
    }

    /**
     * The site role a Page is configured for, whatever its publication state, or null.
     */
    public function roleOf(Page $page): ?string
    {
        return match ($page->getKey()) {
            $this->configuredPageId(SiteSettingsSchema::HOME_PAGE) => self::ROLE_HOME,
            $this->configuredPageId(SiteSettingsSchema::NOT_FOUND_PAGE) => self::ROLE_NOT_FOUND,
            default => null,
        };
    }

    public function flush(): void
    {
        $this->sections = null;
        $this->pages = [];
    }

    public function configuredPageId(string $field): ?int
    {
        foreach ($this->section(SiteSettingsSchema::SECTION_PAGES)->relatedItems ?? [] as $item) {
            if (! $item instanceof RelatedItem || $item->getAttribute('browser_name') !== $field) {
                continue;
            }

            $type = (string) $item->getAttribute('related_type');
            if (is_a(Relation::getMorphedModel($type) ?? $type, Page::class, true)) {
                return (int) $item->getAttribute('related_id');
            }
        }

        return null;
    }

    private function seo(?string $title, ?string $description, ?string $imageUrl, ?string $canonicalUrl): SeoData
    {
        return new SeoData(
            title: $this->documentTitle($title),
            siteName: $this->siteName(),
            description: $description ?? $this->defaultDescription(),
            imageUrl: $imageUrl ?? $this->defaultShareImage()?->url,
            canonicalUrl: $canonicalUrl,
            robots: $this->robots(),
        );
    }

    private static function plainDescription(string $description): ?string
    {
        $plain = trim(html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5));

        return $plain === '' ? null : Str::limit($plain, self::DESCRIPTION_LIMIT);
    }

    private function publicPage(string $field): ?Page
    {
        if (array_key_exists($field, $this->pages)) {
            return $this->pages[$field];
        }

        $id = $this->configuredPageId($field);

        return $this->pages[$field] = $id === null ? null : $this->publicPages()->whereKey($id)->first();
    }

    /**
     * @return Builder<Page>
     */
    private function publicPages(): Builder
    {
        return Page::query()
            ->where('public', true)
            ->published()
            ->visible()
            ->withActiveTranslations(app()->getLocale())
            ->with(['slugs', 'medias', 'metadata']);
    }

    private function text(string $section, string $field): ?string
    {
        return self::filledString($this->section($section)?->input($field));
    }

    private function translatedText(string $section, string $field): ?string
    {
        $values = $this->section($section)?->input($field);
        if (! is_array($values)) {
            return null;
        }

        return self::filledString($values[app()->getLocale()] ?? null)
            ?? self::filledString($values[config('translatable.fallback_locale', config('app.fallback_locale'))] ?? null);
    }

    private function image(string $section, string $role): ?SiteImage
    {
        $block = $this->section($section);
        if ($block === null || ! $block->hasImage($role)) {
            return null;
        }

        $media = $block->imageObject($role);
        $pivot = $media?->getRelation('pivot');

        return new SiteImage(
            url: (string) $block->image($role),
            alt: (string) $block->imageAltText($role),
            width: self::integerOrNull($pivot?->getAttribute('crop_w') ?? $media?->getAttribute('width')),
            height: self::integerOrNull($pivot?->getAttribute('crop_h') ?? $media?->getAttribute('height')),
        );
    }

    private static function integerOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private static function filledString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function section(string $name): ?Block
    {
        if ($this->sections === null) {
            $this->sections = [];
            $settings = AppSetting::query()
                ->whereIn('name', array_keys(SiteSettingsSchema::GROUPS))
                ->with(['blocks' => static fn ($query) => $query->whereNull('parent_id')->with(['medias', 'relatedItems'])])
                ->get();

            foreach ($settings as $setting) {
                foreach ($setting->blocks as $block) {
                    if ($block instanceof Block) {
                        $this->sections[$setting->getAttribute('name').'.'.$block->getAttribute('editor_name')] = $block;
                    }
                }
            }
        }

        return $this->sections[SiteSettingsSchema::groupOf($name).'.'.$name] ?? null;
    }
}

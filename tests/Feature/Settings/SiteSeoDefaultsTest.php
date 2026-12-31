<?php

use Etdv\Wcms\Settings\SeoData;
use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['app.name' => 'Example', 'translatable.locales' => ['en', 'vi']]);
});

/**
 * @param  class-string<Page|Post>  $model
 * @param  array<string, mixed>  $fields
 */
function seoEntity(string $model, array $fields = []): Page|Post
{
    $module = $model === Page::class ? 'pages' : 'posts';
    $languages = [['value' => 'en', 'published' => true]];

    test()->twillRequest('POST', $module, ['title' => ['en' => 'About'], 'languages' => $languages])->assertOk();
    $entity = $model::query()->latest('id')->firstOrFail();

    if ($fields !== []) {
        test()->twillRequest('PUT', "{$module}/{$entity->id}", ['languages' => $languages, 'title' => ['en' => 'About']] + $fields)->assertOk();
    }

    return $model::query()->with(['metadata', 'medias'])->findOrFail($entity->id);
}

function seoSettings(): SiteSettings
{
    $settings = app(SiteSettings::class);
    $settings->flush();

    return $settings;
}

dataset('seo entities', [Page::class, Post::class]);

it('prefers the entity SEO title and description', function (string $model) {
    $entity = seoEntity($model, [
        '_seo_title' => ['en' => 'SEO title'],
        '_seo_description' => ['en' => 'SEO description'],
        'excerpt' => ['en' => 'Excerpt'],
    ]);

    $seo = seoSettings()->seoFor($entity, 'https://example.com/about');

    expect($seo)->toEqual(new SeoData('SEO title | Example', 'Example', 'SEO description', null, 'https://example.com/about'));
})->with('seo entities');

it('falls back to the entity title and plain-text excerpt', function (string $model) {
    $entity = seoEntity($model, ['excerpt' => ['en' => '<p>An <strong>excerpt</strong> &amp; more</p>']]);

    $seo = seoSettings()->seoFor($entity);

    expect($seo->title)->toBe('About | Example')
        ->and($seo->description)->toBe('An excerpt & more');
})->with('seo entities');

it('limits the description length', function () {
    $entity = seoEntity(Page::class, ['_seo_description' => ['en' => str_repeat('a', 300)]]);

    expect(mb_strlen((string) seoSettings()->seoFor($entity)->description))->toBeLessThanOrEqual(SiteSettings::DESCRIPTION_LIMIT + 3);
});

it('falls back to the site default description', function (string $model) {
    saveSiteSettings([SiteSettingsSchema::SECTION_SEO => ['content' => [SiteSettingsSchema::DEFAULT_DESCRIPTION => ['en' => 'Site default']]]])->assertOk();

    expect(seoSettings()->seoFor(seoEntity($model))->description)->toBe('Site default');
})->with('seo entities');

it('falls back to the site default share image', function (string $model) {
    saveSiteSettings([SiteSettingsSchema::SECTION_SEO => ['medias' => [SiteSettingsSchema::SHARE_IMAGE => siteSettingsMedia()]]])->assertOk();
    $settings = seoSettings();

    expect($settings->seoFor(seoEntity($model))->imageUrl)->toBe($settings->defaultShareImage()?->url)->not->toBeNull();
})->with('seo entities');

it('formats the document title with the title pattern', function (?string $pattern, string $expected) {
    saveSiteSettings([
        SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => 'Acme']],
        SiteSettingsSchema::SECTION_SEO => ['content' => [SiteSettingsSchema::TITLE_PATTERN => $pattern]],
    ])->assertOk();

    expect(seoSettings()->seoFor(seoEntity(Page::class))->title)->toBe($expected);
})->with([
    'custom pattern' => ['{title} — {site}', 'About — Acme'],
    'no pattern' => [null, 'About | Acme'],
]);

it('uses the site name alone for a page without a title', function () {
    expect(seoSettings()->seoForTitle()->title)->toBe('Example');
});

it('carries the noindex directive while search engines are discouraged', function () {
    saveSiteSettings([SiteSettingsSchema::SECTION_SEO => ['content' => [SiteSettingsSchema::DISCOURAGE_INDEXING => true]]])->assertOk();

    expect(seoSettings()->seoFor(seoEntity(Page::class))->robots)->toBe(SeoData::NOINDEX)
        ->and(seoSettings()->seoForTitle('Home')->robots)->toBe(SeoData::NOINDEX);
});

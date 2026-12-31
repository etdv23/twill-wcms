<?php

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Models\PageMetadata;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostMetadata;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);
    $this->languages = [['value' => 'en', 'published' => true]];
});

dataset('seo modules', [
    'pages' => ['pages', Page::class, PageMetadata::class],
    'posts' => ['posts', Post::class, PostMetadata::class],
]);

function seoMetadataCreate(string $module, string $model, array $languages): object
{
    test()->twillRequest('POST', $module, ['title' => ['en' => 'SEO subject'], 'languages' => $languages])->assertOk();

    return $model::query()->latest('id')->firstOrFail();
}

it('stores SEO values per configured locale', function (string $module, string $model, string $metadata) {
    $item = seoMetadataCreate($module, $model, $this->languages);

    $this->twillRequest('PUT', "{$module}/{$item->id}", [
        'languages' => $this->languages,
        '_seo_title' => ['en' => 'English title', 'vi' => 'Tiêu đề'],
    ])->assertOk();

    expect($metadata::query()->where('object_id', $item->id)->where('meta_key', '_seo_title')->pluck('meta_value', 'locale')->all())
        ->toEqual(['en' => 'English title', 'vi' => 'Tiêu đề']);
})->with('seo modules');

it('rejects SEO values for unknown locales without storing them', function (string $module, string $model, string $metadata, string $field, string $locale) {
    $item = seoMetadataCreate($module, $model, $this->languages);

    $this->twillRequest('PUT', "{$module}/{$item->id}", [
        'languages' => $this->languages,
        $field => ['en' => 'Valid', $locale => 'Injected'],
    ])->assertStatus(422)->assertJsonValidationErrors($field, responseKey: null);

    expect($metadata::query()->where('object_id', $item->id)->count())->toBe(0);
})->with('seo modules')->with([
    'unknown title locale' => ['_seo_title', 'fr'],
    'overlong description locale' => ['_seo_description', 'not-a-locale-code'],
]);

it('shows the SEO title stored in a restored revision', function (string $module, string $model) {
    $item = seoMetadataCreate($module, $model, $this->languages);
    $this->twillRequest('PUT', "{$module}/{$item->id}", ['languages' => $this->languages, '_seo_title' => ['en' => 'Earlier SEO']])->assertOk();
    $revision = $item->revisions()->latest('id')->firstOrFail();
    $this->twillRequest('PUT', "{$module}/{$item->id}", ['languages' => $this->languages, '_seo_title' => ['en' => 'Current SEO']])->assertOk();

    $restored = $this->twillRequest('GET', "{$module}/restoreRevision/{$item->id}?revisionId={$revision->id}", json: false);

    $restored->assertOk();
    expect(str_replace('\/', '/', (string) $restored->getContent()))->toContain('Earlier SEO')->not->toContain('Current SEO');
})->with('seo modules');

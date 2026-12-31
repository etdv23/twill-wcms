<?php

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Metadata\MetadataField;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);

    foreach ([Page::class, Post::class] as $model) {
        app(MetadataRegistry::class)->register(
            $model,
            MetadataField::translated('_entity_summary')->rules(['max:60']),
            MetadataField::untranslated('_entity_featured')->type('boolean'),
        );
    }
});

dataset('metadata modules', [
    'pages' => ['pages', Page::class, PageRepository::class],
    'posts' => ['posts', Post::class, PostRepository::class],
]);

/**
 * @return list<array{value: string, published: bool}>
 */
function entityMetadataLanguages(): array
{
    return [['value' => 'en', 'published' => true]];
}

/**
 * @param  class-string<Page|Post>  $model
 * @param  array<string, mixed>  $metadata
 */
function entityMetadataSubject(string $module, string $model, array $metadata = []): Page|Post
{
    test()->twillRequest('POST', $module, ['title' => ['en' => 'Metadata subject'], 'languages' => entityMetadataLanguages()])->assertOk();
    $item = $model::query()->latest('id')->firstOrFail();

    if ($metadata !== []) {
        entityMetadataSave($module, $item, $metadata)->assertOk();
    }

    return $item;
}

/**
 * @param  array<string, mixed>  $metadata
 */
function entityMetadataSave(string $module, Page|Post $item, array $metadata): TestResponse
{
    return test()->twillRequest('PUT', "{$module}/{$item->id}", ['languages' => entityMetadataLanguages(), ...$metadata]);
}

/**
 * @param  class-string<Page|Post>  $model
 */
function entityMetadataFresh(string $model, Page|Post $item): Page|Post
{
    return $model::query()->findOrFail($item->id);
}

it('stores translated and untranslated keys and fills the form with them', function (string $module, string $model, string $repository) {
    $item = entityMetadataSubject($module, $model, [
        '_entity_summary' => ['en' => 'English', 'vi' => 'Tiếng Việt'],
        '_entity_featured' => true,
    ]);

    $fields = app($repository)->getFormFields(entityMetadataFresh($model, $item));

    expect($fields['_entity_summary'])->toBe(['en' => 'English', 'vi' => 'Tiếng Việt'])
        ->and($fields['_entity_featured'])->toBeTrue()
        ->and(entityMetadataFresh($model, $item)->metadataValue('_entity_featured', 'vi'))->toBeTrue();
})->with('metadata modules');

it('ignores keys that are not declared', function (string $module, string $model) {
    $item = entityMetadataSubject($module, $model, ['_entity_unknown' => ['en' => 'Ignored']]);

    expect(entityMetadataFresh($model, $item)->metadata()->where('meta_key', '_entity_unknown')->exists())->toBeFalse();
})->with('metadata modules');

it('rejects the whole save when a value fails its rules', function (string $module, string $model, string $repository, array $metadata, string $field) {
    $item = entityMetadataSubject($module, $model);

    entityMetadataSave($module, $item, $metadata)
        ->assertStatus(422)
        ->assertJsonValidationErrors($field, responseKey: null);

    expect(entityMetadataFresh($model, $item)->metadata()->count())->toBe(0);
})->with('metadata modules')->with([
    'too long' => [['_entity_summary' => ['en' => str_repeat('a', 61)], '_entity_featured' => true], '_entity_summary.en'],
    'untranslated keyed by locale' => [['_entity_featured' => ['en' => true]], '_entity_featured'],
]);

it('keeps keys and locales a save omits', function (string $module, string $model) {
    $item = entityMetadataSubject($module, $model, [
        '_entity_summary' => ['en' => 'English', 'vi' => 'Tiếng Việt'],
        '_entity_featured' => true,
    ]);

    entityMetadataSave($module, $item, ['_entity_summary' => ['en' => 'Changed']])->assertOk();
    $fresh = entityMetadataFresh($model, $item);

    expect($fresh->metadataValue('_entity_summary', 'en'))->toBe('Changed')
        ->and($fresh->metadataValue('_entity_summary', 'vi'))->toBe('Tiếng Việt')
        ->and($fresh->metadataValue('_entity_featured'))->toBeTrue();
})->with('metadata modules');

it('leaves stored values unchanged when the form has no field for a declared key', function (string $module, string $model) {
    $item = entityMetadataSubject($module, $model, ['_entity_featured' => true]);

    $this->twillRequest('GET', "{$module}/{$item->id}/edit", json: false)->assertOk();
    entityMetadataSave($module, $item, ['title' => ['en' => 'Renamed']])->assertOk();

    expect(entityMetadataFresh($model, $item)->metadataValue('_entity_featured'))->toBeTrue();
})->with('metadata modules');

it('clears a value emptied in the form', function (string $module, string $model) {
    $item = entityMetadataSubject($module, $model, ['_entity_summary' => ['en' => 'English']]);

    entityMetadataSave($module, $item, ['_entity_summary' => ['en' => '']])->assertOk();

    expect(entityMetadataFresh($model, $item)->metadataValue('_entity_summary', 'en'))->toBeNull();
})->with('metadata modules');

it('shows a revision\'s metadata when it is restored', function (string $module, string $model, string $repository) {
    $item = entityMetadataSubject($module, $model, ['_entity_featured' => true, '_entity_summary' => ['en' => 'Earlier']]);
    $revision = $item->revisions()->latest('id')->firstOrFail();
    entityMetadataSave($module, $item, ['_entity_featured' => false, '_entity_summary' => ['en' => 'Current']])->assertOk();

    $restored = app($repository)->previewForRevision($item->id, $revision->getKey());

    expect($restored->metadataValue('_entity_featured'))->toBeTrue()
        ->and($restored->metadataValue('_entity_summary', 'en'))->toBe('Earlier')
        ->and(app($repository)->getFormFields($restored)['_entity_summary'])->toBe(['en' => 'Earlier']);
})->with('metadata modules');

it('previews submitted metadata without storing it', function (string $module, string $model, string $repository) {
    $item = entityMetadataSubject($module, $model, ['_entity_summary' => ['en' => 'Stored'], '_entity_featured' => true]);

    $preview = app($repository)->preview($item->id, ['_entity_summary' => ['en' => 'Draft']]);

    expect($preview->metadataValue('_entity_summary', 'en'))->toBe('Draft')
        ->and($preview->metadataValue('_entity_featured'))->toBeTrue()
        ->and(entityMetadataFresh($model, $item)->metadataValue('_entity_summary', 'en'))->toBe('Stored');
})->with('metadata modules');

<?php

namespace Etdv\Wcms\Tests\Unit\Metadata;

use Etdv\Wcms\Twill\Metadata\MetadataField;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class MetadataRegistryTestEntity extends Model
{
    protected $fillable = ['title'];

    /** @var list<string> */
    public $translatedAttributes = ['excerpt'];
}

/**
 * @return class-string<MetadataRegistryTestEntity>
 */
function metadataRegistryTestChild(): string
{
    return (new class extends MetadataRegistryTestEntity {})::class;
}

beforeEach(function () {
    $this->registry = new MetadataRegistry;
    config(['translatable.locales' => ['en', 'vi']]);
});

it('applies a model\'s declarations to its subclasses', function () {
    $this->registry->register(MetadataRegistryTestEntity::class, MetadataField::translated('_seo_title'));
    $child = metadataRegistryTestChild();
    $this->registry->register($child, MetadataField::untranslated('_noindex'));

    expect(array_keys($this->registry->for($child)))->toBe(['_noindex', '_seo_title'])
        ->and(array_keys($this->registry->for(new MetadataRegistryTestEntity)))->toBe(['_seo_title']);
});

it('rejects an invalid declaration naming the key and model', function (string $model, MetadataField $field, string $message) {
    $this->registry->register(MetadataRegistryTestEntity::class, MetadataField::translated('_existing'));

    expect(fn () => $this->registry->register($model, $field))
        ->toThrow(InvalidArgumentException::class, $message)
        ->and(fn () => $this->registry->register($model, $field))
        ->toThrow(InvalidArgumentException::class, $model);
})->with([
    'duplicate' => [MetadataRegistryTestEntity::class, MetadataField::untranslated('_existing'), '[_existing]'],
    'duplicate of a parent key' => [fn (): string => metadataRegistryTestChild(), MetadataField::translated('_existing'), '[_existing]'],
    'empty' => [MetadataRegistryTestEntity::class, MetadataField::translated(' '), 'is empty'],
    'too long' => [MetadataRegistryTestEntity::class, MetadataField::translated(str_repeat('k', 101)), 'longer than 100'],
    'fillable attribute' => [MetadataRegistryTestEntity::class, MetadataField::translated('title'), '[title]'],
    'translated attribute' => [MetadataRegistryTestEntity::class, MetadataField::translated('excerpt'), '[excerpt]'],
]);

it('generates validation rules from declarations', function () {
    $this->registry->register(
        MetadataRegistryTestEntity::class,
        MetadataField::translated('_seo_title')->rules(['max:60']),
        MetadataField::untranslated('_noindex')->type('boolean'),
        MetadataField::untranslated('_tags')->type('array'),
    );

    expect($this->registry->rulesFor(MetadataRegistryTestEntity::class))->toBe([
        '_seo_title' => ['sometimes', 'nullable', 'array:en,vi'],
        '_seo_title.*' => ['nullable', 'string', 'max:60'],
        '_noindex' => ['sometimes', 'nullable', 'boolean'],
        '_tags' => ['sometimes', 'nullable', 'array'],
    ]);
});

it('reads declarations from the configured module each time', function () {
    $this->registry->registerConfigModule(MetadataRegistryTestEntity::class, 'pages');
    config(['twill-wcms.pages.metadata' => ['_noindex' => ['type' => 'boolean']]]);

    expect($this->registry->for(metadataRegistryTestChild())['_noindex']->type)->toBe('boolean');

    config(['twill-wcms.pages.metadata' => []]);

    expect($this->registry->for(MetadataRegistryTestEntity::class))->toBe([]);
});

it('rejects a configured key that is also declared in code', function () {
    $this->registry->registerConfigModule(MetadataRegistryTestEntity::class, 'pages');
    $this->registry->register(MetadataRegistryTestEntity::class, MetadataField::translated('_seo_title'));
    config(['twill-wcms.pages.metadata' => ['_seo_title' => []]]);

    $this->registry->validateConfigured();
})->throws(InvalidArgumentException::class, '[_seo_title]');

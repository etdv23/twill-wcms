<?php

namespace Etdv\Wcms\Tests\Feature\Metadata;

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Models\PageMetadata;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Metadata\MetadataField;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Etdv\Wcms\Twill\Models\Metadata;
use Illuminate\Support\Facades\DB;

class MetadataReadTestHostPage extends Page
{
    protected $table = 'pages';
}

beforeEach(function () {
    config(['translatable.locales' => ['en', 'vi']]);
    app(MetadataRegistry::class)->register(
        Page::class,
        MetadataField::translated('_read_summary'),
        MetadataField::untranslated('_read_noindex')->type('boolean'),
        MetadataField::untranslated('_read_weight')->type('integer'),
    );

    $this->page = app(PageRepository::class)->create([
        'title' => ['en' => 'Metadata subject'],
        'languages' => [['value' => 'en', 'published' => true]],
    ]);
    $store = fn (string $locale, string $key, ?string $value) => PageMetadata::query()->create([
        'object_id' => $this->page->id, 'locale' => $locale, 'meta_key' => $key, 'meta_value' => $value,
    ]);
    $store('en', '_read_summary', 'English summary');
    $store('vi', '_read_summary', 'Tóm tắt');
    $store(Metadata::UNTRANSLATED_LOCALE, '_read_noindex', '1');
    $store('en', '_read_stale', 'Left over');
});

it('reads declared values in their type and locale', function () {
    $page = Page::query()->findOrFail($this->page->id);
    app()->setLocale('vi');

    expect($page->metadataValue('_read_summary'))->toBe('Tóm tắt')
        ->and($page->metadataValue('_read_summary', 'en'))->toBe('English summary')
        ->and($page->metadataValue('_read_noindex', 'en'))->toBeTrue()
        ->and($page->metadataValue('_read_noindex', 'vi'))->toBeTrue();
});

it('returns no value for a missing or undeclared key', function () {
    $page = Page::query()->findOrFail($this->page->id);

    expect($page->metadataValue('_read_weight'))->toBeNull()
        ->and($page->metadataValue('_read_stale', 'en'))->toBeNull()
        ->and($page->metadataValues('en'))->toBe([
            '_seo_title' => null,
            '_seo_description' => null,
            '_read_summary' => 'English summary',
            '_read_noindex' => true,
            '_read_weight' => null,
        ]);
});

it('resolves declarations and the metadata model for a host subclass', function () {
    $page = MetadataReadTestHostPage::query()->findOrFail($this->page->id);

    expect($page->getMetadataModel())->toBe(PageMetadata::class)
        ->and($page->metadataValue('_read_summary', 'en'))->toBe('English summary');
});

it('reads eager-loaded metadata without further queries', function () {
    $page = Page::query()->with('metadata')->findOrFail($this->page->id);

    DB::enableQueryLog();
    $page->metadataValues('en');
    $page->metadataValue('_read_summary', 'vi');

    expect(DB::getQueryLog())->toBe([]);
});

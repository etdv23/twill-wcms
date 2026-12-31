<?php

namespace Etdv\Wcms\Tests\Feature\Metadata;

use Etdv\Wcms\Twill\Models\Metadata;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetadataTableTestMetadata extends Metadata
{
    protected $table = 'metadata_table_test_entity_metadata';
}

beforeEach(function () {
    Schema::create('metadata_table_test_entities', function (Blueprint $table): void {
        $table->id();
    });
    Schema::create('metadata_table_test_entity_metadata', function (Blueprint $table): void {
        Metadata::defineTable($table, 'metadata_table_test_entities');
    });
});

afterEach(function () {
    Schema::dropIfExists('metadata_table_test_entity_metadata');
    Schema::dropIfExists('metadata_table_test_entities');
});

it('keeps one row per entity, locale and key', function () {
    $id = DB::table('metadata_table_test_entities')->insertGetId([]);
    $row = ['object_id' => $id, 'locale' => 'en', 'meta_key' => '_seo_title'];

    MetadataTableTestMetadata::upsert([[...$row, 'meta_value' => 'First']], ['object_id', 'locale', 'meta_key']);
    MetadataTableTestMetadata::upsert([[...$row, 'meta_value' => 'Latest']], ['object_id', 'locale', 'meta_key']);

    expect(MetadataTableTestMetadata::query()->pluck('meta_value')->all())->toBe(['Latest']);
});

it('deletes metadata rows with their entity', function () {
    $id = DB::table('metadata_table_test_entities')->insertGetId([]);
    MetadataTableTestMetadata::query()->create(['object_id' => $id, 'locale' => Metadata::UNTRANSLATED_LOCALE, 'meta_key' => '_noindex', 'meta_value' => '1']);

    DB::table('metadata_table_test_entities')->where('id', $id)->delete();

    expect(MetadataTableTestMetadata::query()->count())->toBe(0);
});

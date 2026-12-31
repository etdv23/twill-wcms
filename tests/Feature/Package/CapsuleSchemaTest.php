<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('creates the lookup indexes and columns the capsules query by', function (string $table, string $index) {
    expect(Schema::hasIndex($table, $index))->toBeTrue();
})->with([
    'pages nested set' => ['pages', 'pages_nested_set_index'],
    'pages siblings by position' => ['pages', 'pages_parent_position_index'],
    'tag slugs by locale' => ['post_tag_slugs', 'post_tag_slugs_locale_slug_active_deleted_index'],
    'tag titles by locale' => ['post_tag_translations', 'post_tag_translations_locale_title_key_index'],
    'posts of a tag' => ['post_post_tag', 'post_post_tag_tag_post_index'],
]);

it('stores a nullable title key next to each tag title', function () {
    expect(Schema::hasColumn('post_tag_translations', 'title_key'))->toBeTrue();
});

it('stores a non-translated template defaulting to default on Pages and Posts', function (string $table) {
    expect(Schema::hasColumn($table, 'template'))->toBeTrue()
        ->and(Schema::hasColumn("{$table}_translations", 'template'))->toBeFalse();

    $id = DB::table($table)->insertGetId(['created_at' => now(), 'updated_at' => now()]);

    expect(DB::table($table)->where('id', $id)->value('template'))->toBe('default');
})->with(['pages', 'posts']);

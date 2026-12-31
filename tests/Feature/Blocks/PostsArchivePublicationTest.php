<?php

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

require_once dirname(__DIR__, 2).'/support/posts-archive.php';

const POSTS_ARCHIVE_MISSING = [
    'posts' => 'Posts Archive: select at least one post before publishing.',
    'postCategories' => 'Posts Archive: select a category before publishing.',
];

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->owner = fn (string $module, array $blocks): Page|Post => $module === 'pages'
        ? postsArchivePage($blocks)
        : app(PostRepository::class)->create(postsArchiveFields($blocks));
    $this->save = fn (string $module, Page|Post $owner, array $blocks, bool $published = true) => $this
        ->twillRequest('PUT', "$module/{$owner->id}", postsArchiveFields($blocks, $published));
});

dataset('modules', ['pages' => ['pages', 'default'], 'posts' => ['posts', 'after_content']]);
dataset('sources', ['selected' => ['selected', 'posts'], 'category' => ['category', 'postCategories']]);

it('rejects publishing an incomplete block from the form', function (string $module, string $editor, string $source, string $field) {
    $block = postsArchiveBlock(['posts_archive_source' => $source], editor: $editor);
    $owner = ($this->owner)($module, [$block]);

    ($this->save)($module, $owner, [$block])->assertStatus(422)->assertJsonPath("blocks[{$block['id']}][$field]", [POSTS_ARCHIVE_MISSING[$field]]);

    expect($owner->fresh()->published)->toBeFalsy();
})->with('modules')->with('sources');

it('publishes a complete block', function (string $module, string $editor, string $source) {
    $block = postsArchiveBlock(
        ['posts_archive_source' => $source],
        $source === 'selected' ? [postsArchivePost('A')] : [],
        $source === 'category' ? postsArchiveCategory('News') : null,
        editor: $editor,
    );
    $owner = ($this->owner)($module, []);

    ($this->save)($module, $owner, [$block])->assertOk();

    expect($owner->fresh()->published)->toBeTruthy();
})->with('modules')->with(['selected', 'category', 'featured']);

it('publishes a Featured posts block from the listing', function (string $module, string $editor) {
    $owner = ($this->owner)($module, [postsArchiveBlock(['posts_archive_source' => 'featured'], editor: $editor)]);

    $this->twillRequest('PUT', "$module/publish", ['id' => $owner->id, 'active' => false])->assertOk();

    expect($owner->fresh()->published)->toBeTruthy();
})->with('modules');

it('rejects emptying the block of published content', function (string $module, string $editor) {
    $block = postsArchiveBlock(posts: [postsArchivePost('A')], editor: $editor);
    $owner = ($this->owner)($module, []);
    ($this->save)($module, $owner, [$block])->assertOk();

    ($this->save)($module, $owner, [['browsers' => []] + $block])->assertStatus(422);

    expect(postsArchiveSaved($owner)->getRelated('posts'))->toHaveCount(1);
})->with('modules');

it('rejects an incomplete nested block', function (string $module, string $editor, Closure $nest) {
    $block = $nest($editor);
    $owner = ($this->owner)($module, [$block]);

    ($this->save)($module, $owner, [$block])->assertStatus(422);
    $this->twillRequest('PUT', "$module/publish", ['id' => $owner->id, 'active' => false]);

    expect($owner->fresh()->published)->toBeFalsy();
})->with('modules')->with([
    'Group' => [fn (string $editor): array => submittedBlock('group', blocks: ['group_items' => [postsArchiveBlock(editor: $editor)]], editor: $editor)],
    'Grid column' => [fn (string $editor): array => submittedBlock('grid', blocks: ['grid_items' => [
        submittedBlock('grid-column', blocks: ['grid_column_items' => [postsArchiveBlock(editor: $editor)]], editor: $editor),
    ]], editor: $editor)],
]);

it('rejects publishing from the listing, alone or in bulk', function (string $module, string $editor, string $source, string $field) {
    $incomplete = ($this->owner)($module, [postsArchiveBlock(['posts_archive_source' => $source], editor: $editor)]);
    $complete = ($this->owner)($module, []);

    $single = $this->twillRequest('PUT', "$module/publish", ['id' => $incomplete->id, 'active' => false]);
    $bulk = $this->twillRequest('POST', "$module/bulkPublish", ['ids' => "{$complete->id},{$incomplete->id}", 'publish' => true]);

    expect((string) $single->getContent())->toContain(POSTS_ARCHIVE_MISSING[$field])
        ->and((string) $bulk->getContent())->toContain(POSTS_ARCHIVE_MISSING[$field])
        ->and($incomplete->fresh()->published)->toBeFalsy()
        ->and($complete->fresh()->published)->toBeFalsy();
})->with('modules')->with('sources');

it('publishes when every selected Post is unavailable', function (string $module, string $editor) {
    $owner = ($this->owner)($module, []);
    $block = postsArchiveBlock(posts: [postsArchivePost('Draft', ['published' => false])], editor: $editor);

    ($this->save)($module, $owner, [$block])->assertOk();

    expect($owner->fresh()->published)->toBeTruthy();
})->with('modules');

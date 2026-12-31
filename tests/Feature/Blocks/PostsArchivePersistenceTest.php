<?php

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Illuminate\Support\Facades\Exceptions;

require_once dirname(__DIR__, 2).'/support/posts-archive.php';

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->page = postsArchivePage([]);
    $this->save = fn (array $block) => $this->twillRequest('PUT', "pages/{$this->page->id}", postsArchiveFields([$block]));
});

it('keeps the settings, Post order and category after reopening, without reporting an error', function () {
    Exceptions::fake();
    $category = postsArchiveCategory('Local', postsArchiveCategory('News'));
    [$a, $b, $c] = [postsArchivePost('A'), postsArchivePost('B'), postsArchivePost('C', ['published' => false])];
    $content = [
        'posts_archive_title' => ['en' => 'Latest'],
        'posts_archive_description' => ['en' => '<p>From <strong>us</strong></p>'],
        'posts_archive_source' => 'category',
        'posts_archive_count' => '4',
        'posts_archive_padding_top' => 'pt-4',
        'posts_archive_margin_left' => 'ml-12',
        'posts_archive_anchor' => 'news',
        'posts_archive_html_classes' => 'featured',
    ];
    ($this->save)(postsArchiveBlock($content, [$c, $a, $b], $category))->assertOk();

    $block = postsArchiveSaved($this->page);
    $html = html_entity_decode((string) $this->twillRequest('GET', "pages/{$this->page->id}/edit", json: false)->assertOk()->getContent());

    expect($block->content)->toMatchArray($content)
        ->and($block->getRelated('posts')->pluck('id')->all())->toBe([$c->id, $a->id, $b->id])
        ->and($block->getRelated('postCategories')->pluck('id')->all())->toBe([$category->id])
        ->and($html)->toContain("blocks[{$block->id}][posts]", "blocks[{$block->id}][postCategories]", 'News \/ Local')
        ->and(stripslashes($html))->toContain("/posts/{$a->id}/edit");
    Exceptions::assertNothingReported();
});

it('saves incomplete drafts', function (array $content) {
    ($this->save)(postsArchiveBlock($content + ['posts_archive_anchor' => 'kept']))->assertOk();

    expect(postsArchiveSaved($this->page)->input('posts_archive_anchor'))->toBe('kept');
})->with([
    'no Posts' => [[]],
    'no category' => [['posts_archive_source' => 'category']],
    'featured' => [['posts_archive_source' => 'featured']],
]);

it('rejects a number of posts outside 1 to 12 without changing the saved block', function (string $source, mixed $count) {
    $category = postsArchiveCategory('News');
    $block = postsArchiveBlock(['posts_archive_source' => $source, 'posts_archive_count' => 5], category: $category);
    ($this->save)($block)->assertOk();

    $block['content']['posts_archive_count'] = $count;
    ($this->save)($block)->assertStatus(422)->assertJsonPath("blocks[{$block['id']}][posts_archive_count]", ['Enter a number of posts from 1 to 12.']);

    expect(postsArchiveSaved($this->page)->input('posts_archive_count'))->toBe(5);
})->with(['category', 'featured'])->with([0, 13, '0', '13', 'many', '2.5']);

it('accepts a blank or valid number of posts', function (mixed $count) {
    ($this->save)(postsArchiveBlock(['posts_archive_source' => 'category', 'posts_archive_count' => $count], category: postsArchiveCategory('News')))->assertOk();
    ($this->save)(postsArchiveBlock(['posts_archive_source' => 'featured', 'posts_archive_count' => $count]))->assertOk();
})->with([[null], [''], ['1'], [12]]);

it('rejects 13 Posts on their field, also in nested blocks', function (?string $parent, ?string $editor) {
    $posts = array_map(fn (int $number): Post => postsArchivePost("Post $number"), range(1, 13));
    $archive = postsArchiveBlock(posts: $posts);
    $block = $parent ? submittedBlock($parent, blocks: [$editor => [$archive]]) : $archive;

    ($this->save)($block)->assertStatus(422)->assertJsonPath("blocks[{$archive['id']}][posts]", ['Select at most 12 posts.']);

    expect(Page::query()->findOrFail($this->page->id)->blocks()->count())->toBe(0);
})->with([
    'top level' => [null, null],
    'Group' => ['group', 'group_items'],
]);

it('ignores values of the other source', function () {
    $posts = array_map(fn (int $number): Post => postsArchivePost("Post $number"), range(1, 13));

    ($this->save)(postsArchiveBlock(['posts_archive_source' => 'selected', 'posts_archive_count' => 99], [$posts[0]]))->assertOk();
    ($this->save)(postsArchiveBlock(['posts_archive_source' => 'category'], $posts, postsArchiveCategory('News')))->assertOk();
    ($this->save)(postsArchiveBlock(['posts_archive_source' => 'featured'], $posts))->assertOk();
});

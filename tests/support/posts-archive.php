<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

require_once __DIR__.'/submitted-blocks.php';

/**
 * Creates a Post that is published in English unless the fields say otherwise.
 *
 * @param  array<string, mixed>  $fields
 * @param  list<PostCategory>  $categories
 */
function postsArchivePost(string $title, array $fields = [], array $categories = []): Post
{
    $post = app(PostRepository::class)->create($fields + [
        'title' => ['en' => $title],
        'published' => true,
        'languages' => publishedLanguages('en'),
        'browsers' => ['categories' => array_map(postsArchiveItem(...), $categories)],
    ]);

    return $post instanceof Post ? $post : throw new RuntimeException('The Post was not created.');
}

function postsArchiveCategory(string $title, ?PostCategory $parent = null): PostCategory
{
    $category = app(PostCategoryRepository::class)->create([
        'title' => ['en' => $title],
        'parent_id' => $parent?->getKey(),
        'languages' => publishedLanguages('en'),
    ]);

    return $category instanceof PostCategory ? $category : throw new RuntimeException('The category was not created.');
}

/**
 * @return array{id: int, endpointType: string}
 */
function postsArchiveItem(Post|PostCategory $model): array
{
    return ['id' => (int) $model->getKey(), 'endpointType' => $model->getMorphClass()];
}

/**
 * @param  array<string, mixed>  $content
 * @param  list<Post>  $posts
 * @return array<string, mixed>
 */
function postsArchiveBlock(
    array $content = [],
    array $posts = [],
    ?PostCategory $category = null,
    string $editor = 'default',
): array {
    return submittedBlock(
        'posts-archive',
        $content,
        browsers: array_filter([
            'posts' => array_map(postsArchiveItem(...), $posts),
            'postCategories' => $category ? [postsArchiveItem($category)] : [],
        ]),
        editor: $editor,
    );
}

/**
 * @param  list<array<string, mixed>>  $blocks
 * @return array<string, mixed>
 */
function postsArchiveFields(array $blocks, bool $published = false): array
{
    return [
        'title' => ['en' => 'Archive owner'],
        'slug' => ['en' => 'archive-owner'],
        'published' => $published,
        'languages' => publishedLanguages('en'),
        'blocks' => $blocks,
    ];
}

/**
 * @param  list<array<string, mixed>>  $blocks
 */
function postsArchivePage(array $blocks): Page
{
    $page = app(PageRepository::class)->create(postsArchiveFields($blocks));

    return $page instanceof Page ? $page : throw new RuntimeException('The Page was not created.');
}

function postsArchiveSaved(Page|Post $owner): Block
{
    $block = $owner->newQuery()->findOrFail($owner->getKey())->blocks()->where('type', 'posts-archive')->first();

    return $block instanceof Block ? $block : throw new RuntimeException('No Posts Archive was saved.');
}

/**
 * @return list<string>
 */
function postsArchiveTitles(string $html): array
{
    preg_match_all('/<article class="wcms-post-card.*?<a [^>]*>(.*?)<\/a>/s', $html, $titles);

    return array_map(html_entity_decode(...), $titles[1]);
}

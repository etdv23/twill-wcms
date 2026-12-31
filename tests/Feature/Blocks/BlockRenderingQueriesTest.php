<?php

/*
 * Twill's Block model eager-loads `children` and `medias`, so rendering runs a
 * fixed number of queries per nesting level rather than per block. These tests
 * guard that property for the package's blocks.
 */

use A17\Twill\Helpers\BlockRenderer;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Illuminate\Support\Facades\DB;

require_once dirname(__DIR__, 2).'/support/buttons-group.php';

/**
 * @return array<int, array<string, mixed>>
 */
function blocksRenderingQueriesUnits(int $units, string $editorName = 'default'): array
{
    $locale = app()->getLocale();
    $item = fn (): array => submittedBlock('accordion_item', [
        'accordion_item_title' => [$locale => 'Question'],
        'accordion_item_content' => [$locale => '<p>Answer</p>'],
    ], repeater: true);
    $blocks = [];

    for ($unit = 0; $unit < $units; $unit++) {
        $blocks[] = submittedBlock('group', blocks: ['group_items' => [submittedBlock('image')]], editor: $editorName);
        $blocks[] = submittedBlock('accordion', blocks: ['accordion_items' => [$item(), $item()]], editor: $editorName);
        $blocks[] = submittedBlock('grid', blocks: ['grid_items' => [
            submittedBlock('grid-column', blocks: ['grid_column_items' => [submittedBlock('image')]]),
        ]], editor: $editorName);
    }

    return $blocks;
}

function blocksRenderingQueriesCount(Closure $render): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $html = $render();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return [$count, $html];
}

it('renders Page blocks with a query count independent of the number of blocks', function () {
    $locale = app()->getLocale();
    $pages = app(PageRepository::class);
    $create = fn (int $units): Page => $pages->create([
        'title' => [$locale => "Page with {$units} units"],
        'languages' => publishedLanguages($locale),
        'blocks' => blocksRenderingQueriesUnits($units),
    ]);
    $small = $create(1);
    $large = $create(5);

    [$smallQueries, $smallHtml] = blocksRenderingQueriesCount(fn () => Page::query()->findOrFail($small->id)->renderBlocks());
    [$largeQueries, $largeHtml] = blocksRenderingQueriesCount(fn () => Page::query()->findOrFail($large->id)->renderBlocks());

    expect(substr_count($smallHtml, 'twill-block-accordion'))->toBe(1)
        ->and(substr_count($largeHtml, 'twill-block-accordion'))->toBe(5)
        ->and(substr_count($largeHtml, 'data-twe-collapse-init'))->toBe(10)
        ->and(substr_count($largeHtml, 'twill-block-image'))->toBe(10)
        ->and($largeQueries)->toBe($smallQueries);
});

it('renders the Post after-content editor with a query count independent of the number of blocks', function () {
    $locale = app()->getLocale();
    $posts = app(PostRepository::class);
    $create = fn (int $units): Post => $posts->create([
        'title' => [$locale => "Post with {$units} units"],
        'languages' => publishedLanguages($locale),
        'blocks' => blocksRenderingQueriesUnits($units, Post::AFTER_CONTENT_EDITOR),
    ]);
    $small = $create(1);
    $large = $create(5);

    $render = fn (Post $post): string => BlockRenderer::fromEditor(Post::query()->findOrFail($post->id), Post::AFTER_CONTENT_EDITOR)->render();
    [$smallQueries] = blocksRenderingQueriesCount(fn () => $render($small));
    [$largeQueries, $largeHtml] = blocksRenderingQueriesCount(fn () => $render($large));

    expect(substr_count($largeHtml, 'twill-block-accordion'))->toBe(5)
        ->and(substr_count($largeHtml, 'twill-block-image'))->toBe(10)
        ->and($largeQueries)->toBe($smallQueries);
});

it('renders buttons that link to content with a query count independent of their number', function (string $block, string $repeater, string $linked) {
    $this->actingAsTwillSuperadmin();
    $target = fn (int $number): Page|Post => $linked === 'pages' ? siteSettingsPage("Page $number") : postsArchivePost("Post $number");
    $create = fn (int $count): Page => postsArchivePage([
        submittedBlock($block, blocks: [$repeater => array_map(fn (int $number): array => buttonsGroupButton(linked: $target($number)), range(1, $count))]),
    ]);
    [$small, $large] = [$create(1), $create(6)];

    [$smallQueries, $smallHtml] = blocksRenderingQueriesCount(fn () => Page::query()->findOrFail($small->id)->renderBlocks());
    [$largeQueries, $largeHtml] = blocksRenderingQueriesCount(fn () => Page::query()->findOrFail($large->id)->renderBlocks());

    expect(substr_count($smallHtml, '<a'))->toBe(1)
        ->and(substr_count($largeHtml, '<a'))->toBe(6)
        ->and($largeQueries)->toBe($smallQueries);
})->with([['buttons-group', 'buttons_group_buttons'], ['banner', 'banner_buttons']])->with(['pages', 'posts']);

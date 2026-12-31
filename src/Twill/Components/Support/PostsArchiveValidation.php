<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Models\Block;
use A17\Twill\Models\Contracts\TwillModelContract;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostsArchiveQuery;
use Illuminate\Validation\ValidationException;

/**
 * Checks each Posts Archive for its chosen source only: limits on every save, the required field on publication.
 */
final class PostsArchiveValidation
{
    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public static function validateSubmission(array $blocks): void
    {
        SubmittedBlocks::each($blocks, 'posts-archive', static function (array $block): void {
            $content = (array) ($block['content'] ?? []);

            $source = PostsArchiveData::source($content['posts_archive_source'] ?? null);
            $count = $content['posts_archive_count'] ?? null;

            if (in_array($source, PostsArchiveData::COUNTED_SOURCES, true) && filled($count) && ! PostsArchiveQuery::isValidCount($count)) {
                self::fail($block['id'] ?? '', 'posts_archive_count', 'Enter a number of posts from 1 to '.PostsArchiveQuery::MAX_POSTS.'.');
            }

            if ($source === PostsArchiveData::SOURCE_CATEGORY && count($block['browsers'][PostsArchiveData::CATEGORY_FIELD] ?? []) > 1) {
                self::fail($block['id'] ?? '', PostsArchiveData::CATEGORY_FIELD, 'Select only one category.');
            }

            if ($source === PostsArchiveData::SOURCE_SELECTED && count($block['browsers'][PostsArchiveData::POSTS_FIELD] ?? []) > PostsArchiveQuery::MAX_POSTS) {
                self::fail($block['id'] ?? '', PostsArchiveData::POSTS_FIELD, 'Select at most '.PostsArchiveQuery::MAX_POSTS.' posts.');
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public static function validatePublicationSubmission(array $blocks): void
    {
        SubmittedBlocks::each($blocks, 'posts-archive', static function (array $block): void {
            $content = (array) ($block['content'] ?? []);

            self::requireSource(
                $block['id'] ?? '',
                $content['posts_archive_source'] ?? null,
                static fn (string $browser): bool => ($block['browsers'][$browser] ?? []) !== [],
            );
        });
    }

    public static function validatePublication(TwillModelContract $model): void
    {
        /** @var iterable<Block> $blocks */
        $blocks = $model->blocks()->where('type', 'posts-archive')->with('relatedItems.related')->get();

        foreach ($blocks as $block) {
            self::requireSource(
                $block->getKey(),
                $block->input('posts_archive_source'),
                static fn (string $browser): bool => $block->getRelated($browser)->isNotEmpty(),
            );
        }
    }

    /**
     * @param  callable(string): bool  $hasSelection
     */
    private static function requireSource(int|string $id, mixed $source, callable $hasSelection): void
    {
        [$browser, $message] = match (PostsArchiveData::source($source)) {
            PostsArchiveData::SOURCE_CATEGORY => [PostsArchiveData::CATEGORY_FIELD, 'Posts Archive: select a category before publishing.'],
            PostsArchiveData::SOURCE_FEATURED => [null, ''],
            default => [PostsArchiveData::POSTS_FIELD, 'Posts Archive: select at least one post before publishing.'],
        };

        if ($browser !== null && ! $hasSelection($browser)) {
            self::fail($id, $browser, $message);
        }
    }

    private static function fail(int|string $id, string $field, string $message): never
    {
        throw ValidationException::withMessages(["blocks[$id][$field]" => $message]);
    }
}

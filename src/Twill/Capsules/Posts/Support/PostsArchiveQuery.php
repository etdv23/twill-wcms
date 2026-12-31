<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Support;

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class PostsArchiveQuery
{
    public const MAX_POSTS = 12;

    private const RELATIONS = ['translations', 'slugs', 'medias'];

    /**
     * Load browser targets together to avoid Twill querying each pick separately.
     *
     * @return Collection<int, Post>
     */
    public static function selected(Block $block, string $browser, string $locale): Collection
    {
        $block->loadMissing('relatedItems.related');

        $posts = $block->getRelated($browser)
            ->filter(static fn (mixed $post): bool => $post instanceof Post)
            ->take(self::MAX_POSTS)
            ->values();

        return self::available((new Collection($posts->all()))->loadMissing(self::RELATIONS), $block, $locale);
    }

    /**
     * The newest Posts of the category selected in a browser field, including its subcategories.
     *
     * @return Collection<int, Post>
     */
    public static function inCategory(Block $block, string $browser, mixed $count, string $locale): Collection
    {
        $category = $block->getRelated($browser)->first();
        if (! $category instanceof PostCategory) {
            return new Collection;
        }

        return self::newest(
            Post::query()->whereHas('categories', static fn (Builder $categories) => $categories->whereDescendantOrSelf($category)),
            $block,
            $count,
            $locale,
        );
    }

    /**
     * @return Collection<int, Post>
     */
    public static function featured(Block $block, mixed $count, string $locale): Collection
    {
        return self::newest(Post::query()->where('featured', true), $block, $count, $locale);
    }

    public static function isValidCount(mixed $count): bool
    {
        return filter_var($count, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_POSTS]]) !== false;
    }

    /**
     * Filter eligibility before limiting the query so unavailable posts don't consume slots.
     *
     * @param  Builder<Post>  $query
     * @return Collection<int, Post>
     */
    private static function newest(Builder $query, Block $block, mixed $count, string $locale): Collection
    {
        $posts = $query
            ->published()
            ->visible()
            ->withActiveTranslations($locale)
            ->whereHas('slugs', static fn (Builder $slugs) => $slugs->where('locale', $locale)->where('active', true)->where('slug', '!=', ''))
            ->whereKeyNot(self::owningPostId($block) ?? 0)
            ->with(self::RELATIONS)
            ->orderByRaw('COALESCE(publish_start_date, created_at) DESC')
            ->orderByDesc('id')
            ->limit(self::limit($count))
            ->get();

        return self::available($posts, $block, $locale);
    }

    private static function limit(mixed $count): int
    {
        return self::isValidCount($count) ? (int) $count : self::MAX_POSTS;
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return Collection<int, Post>
     */
    private static function available(Collection $posts, Block $block, string $locale): Collection
    {
        $owner = self::owningPostId($block);

        return $posts
            ->filter(static fn (Post $post): bool => (int) $post->getKey() !== $owner && $post->publicUrl($locale) !== null)
            ->values();
    }

    /**
     * Every block, nested or not, stores the model it belongs to.
     */
    private static function owningPostId(Block $block): ?int
    {
        return $block->getAttribute('blockable_type') === (new Post)->getMorphClass()
            ? (int) $block->getAttribute('blockable_id')
            : null;
    }
}

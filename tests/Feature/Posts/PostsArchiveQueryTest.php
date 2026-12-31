<?php

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostsArchiveQuery;
use Illuminate\Support\Facades\DB;

require_once dirname(__DIR__, 2).'/support/posts-archive.php';

/**
 * @return list<string>
 */
function postsArchiveQueryTitles(Page|Post $owner, mixed $count = null, string $locale = 'en'): array
{
    $block = postsArchiveSaved($owner);
    $posts = match ($block->input('posts_archive_source')) {
        'category' => PostsArchiveQuery::inCategory($block, 'postCategories', $count, $locale),
        'featured' => PostsArchiveQuery::featured($block, $count, $locale),
        default => PostsArchiveQuery::selected($block, 'posts', $locale),
    };

    return array_values($posts->map(fn (Post $post): string => (string) $post->translate('en')?->title)->all());
}

function postsArchiveQueryCategoryPage(PostCategory $category): Page
{
    return postsArchivePage([postsArchiveBlock(['posts_archive_source' => 'category'], category: $category)]);
}

/** @return array<string, array{Closure(Post): mixed}> */
function postsArchiveUnavailable(): array
{
    return [
        'unpublished' => [fn (Post $post) => $post->forceFill(['published' => false])->save()],
        'scheduled' => [fn (Post $post) => $post->forceFill(['publish_start_date' => now()->addDay()])->save()],
        'expired' => [fn (Post $post) => $post->forceFill(['publish_end_date' => now()->subDay()])->save()],
        'untranslated' => [fn (Post $post) => $post->translations()->where('locale', 'en')->update(['active' => false])],
    ];
}

beforeEach(function () {
    config(['translatable.locales' => ['en', 'fr']]);
});

describe('selected Posts', function () {
    it('keeps the saved order', function () {
        [$a, $b, $c] = [postsArchivePost('A'), postsArchivePost('B'), postsArchivePost('C')];

        expect(postsArchiveQueryTitles(postsArchivePage([postsArchiveBlock(posts: [$c, $a, $b])])))->toBe(['C', 'A', 'B']);
    });

    it('returns at most 12 stored Posts', function () {
        $posts = array_map(fn (int $number): Post => postsArchivePost("Post $number"), range(1, 13));
        $page = postsArchivePage([postsArchiveBlock(posts: array_slice($posts, 0, 12))]);
        postsArchiveSaved($page)->saveRelated($posts, 'posts');

        expect(postsArchiveQueryTitles($page))->toHaveCount(12)->not->toContain('Post 13');
    });

    it('skips an unavailable Post without a gap', function (Closure $hide) {
        $posts = [postsArchivePost('A'), postsArchivePost('Hidden'), postsArchivePost('B')];
        $hide($posts[1]);

        expect(postsArchiveQueryTitles(postsArchivePage([postsArchiveBlock(posts: $posts)])))->toBe(['A', 'B']);
    })->with(postsArchiveUnavailable());

    it('skips a trashed Post', function () {
        $trashed = postsArchivePost('Trashed');
        $page = postsArchivePage([postsArchiveBlock(posts: [$trashed, postsArchivePost('A')])]);
        $trashed->delete();

        expect(postsArchiveQueryTitles($page))->toBe(['A']);
    });

    it('lists only Posts active in the requested locale', function () {
        $page = postsArchivePage([postsArchiveBlock(posts: [postsArchivePost('English only')])]);

        expect(postsArchiveQueryTitles($page, locale: 'fr'))->toBe([])
            ->and(postsArchiveQueryTitles($page))->toBe(['English only']);
    });
});

describe('category Posts', function () {
    beforeEach(function () {
        $this->category = postsArchiveCategory('News');
    });

    it('includes subcategories, lists each Post once and leaves out other categories', function () {
        $child = postsArchiveCategory('Local', $this->category);
        $grandchild = postsArchiveCategory('City', $child);
        postsArchivePost('Deep', categories: [$grandchild]);
        postsArchivePost('Both', categories: [$this->category, $child]);
        postsArchivePost('Elsewhere', categories: [postsArchiveCategory('Sport')]);

        expect(postsArchiveQueryTitles(postsArchiveQueryCategoryPage($this->category)))->toBe(['Both', 'Deep']);
    });

    it('orders by publish start date, or creation date without one, newest first', function () {
        $created = postsArchivePost('Created 3 days ago', categories: [$this->category]);
        Post::query()->whereKey($created->getKey())->update(['created_at' => now()->subDays(3)]);
        postsArchivePost('Started 5 days ago', ['publish_start_date' => now()->subDays(5)->toDateTimeString()], [$this->category]);
        postsArchivePost('Started yesterday', ['publish_start_date' => now()->subDay()->toDateTimeString()], [$this->category]);

        expect(postsArchiveQueryTitles(postsArchiveQueryCategoryPage($this->category)))
            ->toBe(['Started yesterday', 'Created 3 days ago', 'Started 5 days ago']);
    });

    it('applies the number of posts after leaving out unavailable Posts', function (Closure $hide) {
        foreach (range(1, 4) as $number) {
            postsArchivePost("Post $number", categories: [$this->category]);
        }
        $hide(postsArchivePost('Hidden', categories: [$this->category]));
        postsArchivePost('Trashed', categories: [$this->category])->delete();

        expect(postsArchiveQueryTitles(postsArchiveQueryCategoryPage($this->category), '3'))->toBe(['Post 4', 'Post 3', 'Post 2']);
    })->with(postsArchiveUnavailable());

    it('falls back to 12 Posts without a usable number', function (mixed $count) {
        foreach (range(1, 13) as $number) {
            postsArchivePost("Post $number", categories: [$this->category]);
        }

        expect(postsArchiveQueryTitles(postsArchiveQueryCategoryPage($this->category), $count))->toHaveCount(12);
    })->with([[null], [''], ['0'], [13], ['many'], [['3']]]);

    it('returns nothing for a deleted category', function () {
        postsArchivePost('A', categories: [$this->category]);
        $page = postsArchiveQueryCategoryPage($this->category);
        $this->category->delete();

        expect(postsArchiveQueryTitles($page))->toBe([]);
    });
});

describe('featured Posts', function () {
    beforeEach(function () {
        $this->page = postsArchivePage([postsArchiveBlock(['posts_archive_source' => 'featured'])]);
    });

    it('lists only featured Posts, newest first', function () {
        postsArchivePost('Older', ['featured' => true, 'publish_start_date' => now()->subDays(5)->toDateTimeString()]);
        postsArchivePost('Newer', ['featured' => true, 'publish_start_date' => now()->subDay()->toDateTimeString()]);
        postsArchivePost('Not featured');

        expect(postsArchiveQueryTitles($this->page))->toBe(['Newer', 'Older']);
    });

    it('applies the number of posts after leaving out unavailable Posts', function (Closure $hide) {
        foreach (range(1, 4) as $number) {
            postsArchivePost("Post $number", ['featured' => true]);
        }
        $hide(postsArchivePost('Hidden', ['featured' => true]));

        expect(postsArchiveQueryTitles($this->page, '3'))->toBe(['Post 4', 'Post 3', 'Post 2']);
    })->with(postsArchiveUnavailable());

    it('lists at most 12 Posts without a number', function () {
        foreach (range(1, 13) as $number) {
            postsArchivePost("Post $number", ['featured' => true]);
        }

        expect(postsArchiveQueryTitles($this->page))->toHaveCount(12);
    });

    it('follows the featured mark without editing the block', function () {
        $post = postsArchivePost('A', ['featured' => true]);
        $post->forceFill(['featured' => false])->save();

        expect(postsArchiveQueryTitles($this->page))->toBe([]);
    });
});

it('leaves out the Post that owns the block', function (string $source) {
    $category = postsArchiveCategory('News');
    $others = [postsArchivePost('A', ['featured' => true], [$category]), postsArchivePost('B', ['featured' => true], [$category])];
    $owner = postsArchivePost('Owner', ['featured' => true], [$category]);
    app(PostRepository::class)->update($owner->id, postsArchiveFields([
        postsArchiveBlock(['posts_archive_source' => $source], [$others[0], $owner, $others[1]], $category, editor: Post::AFTER_CONTENT_EDITOR),
    ], published: true));

    expect(postsArchiveQueryTitles($owner, 2))->toEqualCanonicalizing(['A', 'B']);
})->with(['selected', 'category', 'featured']);

it('uses the same number of queries for 2 and 12 Posts', function (string $source) {
    $count = function (int $size) use ($source): int {
        Post::query()->update(['featured' => false]);
        $category = postsArchiveCategory("Category $size");
        $posts = array_map(fn (int $number): Post => postsArchivePost("Post $size-$number", ['featured' => true], [$category]), range(1, $size));
        $page = postsArchivePage([postsArchiveBlock(['posts_archive_source' => $source], $posts, $category)]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $html = Page::query()->findOrFail($page->id)->renderBlocks();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect(postsArchiveTitles($html))->toHaveCount($size);

        return $queries;
    };

    expect($count(12))->toBe($count(2));
})->with(['selected', 'category', 'featured']);

<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostTagRepository;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->languages = [['value' => 'en', 'published' => true]];
    $this->createDraft = function (): Post {
        $this->twillRequest('POST', 'posts', ['languages' => $this->languages])->assertOk();

        return Post::query()->latest('id')->firstOrFail();
    };
    $this->fillPost = fn (Post $post) => $this->twillRequest('PUT', "posts/{$post->id}", [
        'title' => ['en' => 'First story'],
        'excerpt' => ['en' => 'A short intro'],
        'author' => 'Byline',
        'languages' => $this->languages,
        'publish_start_date' => '2027-01-02 10:00:00',
        'publish_end_date' => '2027-01-10 10:00:00',
        '_seo_title' => ['en' => 'Search title'],
    ]);
});

it('renders the Posts listing', function () {
    $this->twillRequest('GET', 'posts', json: false)->assertOk();
});

it('offers category paths and tags in the Posts filters without deleted terms', function () {
    $categories = app(PostCategoryRepository::class);
    $tags = app(PostTagRepository::class);
    $createCategory = fn (string $title, ?int $parentId = null) => $categories->create([
        'title' => ['en' => $title],
        'parent_id' => $parentId,
        'published' => false,
        'languages' => $this->languages,
    ]);
    $company = $createCategory('Company');
    $products = $createCategory('Products');
    $companyNews = $createCategory('News', $company->id);
    $productsNews = $createCategory('News', $products->id);
    $createCategory('Deleted category')->delete();
    $tag = $tags->create(['title' => ['en' => 'Product launch'], 'languages' => $this->languages]);
    $tags->create(['title' => ['en' => 'Deleted tag'], 'languages' => $this->languages])->delete();

    $this->twillRequest('GET', 'posts', json: false)
        ->assertOk()
        ->assertSee('name="category"', false)
        ->assertSee('name="tag"', false);

    $listing = $this->twillRequest('GET', 'posts')->assertOk();
    $listing->assertJsonCount(5, 'categoryList')
        ->assertJsonPath('categoryList.all', 'All')
        ->assertJsonPath("categoryList.{$companyNews->id}", 'Company / News')
        ->assertJsonPath("categoryList.{$productsNews->id}", 'Products / News')
        ->assertJsonCount(2, 'tagList')
        ->assertJsonPath('tagList.all', 'All')
        ->assertJsonPath("tagList.{$tag->id}", 'Product launch');
});

it('lists each Post in a selected category branch once before paginating', function () {
    $categories = app(PostCategoryRepository::class);
    $createCategory = fn (string $title, ?int $parentId = null) => $categories->create([
        'title' => ['en' => $title],
        'parent_id' => $parentId,
        'languages' => $this->languages,
    ]);
    $company = $createCategory('Company');
    $news = $createCategory('News', $company->id);
    $releases = $createCategory('Releases', $news->id);
    $products = $createCategory('Products');

    $posts = app(PostRepository::class);
    $createPost = fn (string $title, array $categoryIds = []) => $posts->create([
        'title' => ['en' => $title],
        'languages' => $this->languages,
        'browsers' => ['categories' => array_map(fn (int $id): array => ['id' => $id], $categoryIds)],
    ]);
    $atRoot = $createPost('Company story', [$company->id]);
    $atChild = $createPost('News story', [$news->id]);
    $atGrandchild = $createPost('Release story', [$releases->id]);
    $multipleMatches = $createPost('Shared story', [$products->id, $company->id, $releases->id]);
    $createPost('Outside the branch', [$products->id]);
    $createPost('No category');

    $query = http_build_query(['filter' => json_encode(['category' => $company->id])]);
    $listing = $this->twillRequest('GET', "posts?{$query}")->assertOk();
    expect(array_column($listing->json('tableData'), 'id'))
        ->toBe([$multipleMatches->id, $atGrandchild->id, $atChild->id, $atRoot->id]);

    $this->twillRequest('GET', "posts?{$query}&offset=1&page=2")->assertOk()
        ->assertJsonPath('maxPage', 4)
        ->assertJsonCount(1, 'tableData')
        ->assertJsonPath('tableData.0.id', $atGrandchild->id);
});

it('combines an exact tag selection with category, title search and Draft status', function () {
    $category = app(PostCategoryRepository::class)->create(['title' => ['en' => 'Company'], 'languages' => $this->languages]);
    $tags = app(PostTagRepository::class);
    $product = $tags->create(['title' => ['en' => 'Product'], 'languages' => $this->languages]);
    $otherTag = $tags->create(['title' => ['en' => 'Other tag'], 'languages' => $this->languages]);
    $posts = app(PostRepository::class);
    $createPost = fn (string $title, int $tagId, bool $inCategory = true, bool $published = false) => $posts->create([
        'title' => ['en' => $title],
        'languages' => $this->languages,
        'published' => $published,
        'browsers' => ['categories' => $inCategory ? [['id' => $category->id]] : []],
        'post_tag_selection' => [['id' => $tagId]],
    ]);
    $match = $createPost('Launch draft', $product->id);
    $outsideCategory = $createPost('Launch outside', $product->id, inCategory: false);
    $outsideSearch = $createPost('Retrospective', $product->id);
    $published = $createPost('Launch published', $product->id, published: true);
    $createPost('Launch without Product', $otherTag->id);

    $listIds = function (array $filter): array {
        $query = http_build_query(['filter' => json_encode($filter)]);
        $response = $this->twillRequest('GET', "posts?{$query}")->assertOk();

        return array_column($response->json('tableData'), 'id');
    };

    expect($listIds(['tag' => (string) $product->id]))
        ->toBe([$published->id, $outsideSearch->id, $outsideCategory->id, $match->id]);
    $filters = ['tag' => $product->id, 'search' => 'Launch', 'status' => 'draft'];
    expect($listIds($filters + ['category' => $category->id]))->toBe([$match->id]);
    expect($listIds($filters + ['category' => 'all']))->toBe([$outsideCategory->id, $match->id]);
});

it('returns no Posts for a stale or malformed taxonomy selection', function (string $filter, mixed $value) {
    ($this->createDraft)();
    $query = http_build_query(['filter' => json_encode([$filter => $value])]);

    $this->twillRequest('GET', "posts?{$query}")
        ->assertOk()
        ->assertJsonCount(0, 'tableData');
})->with([
    'missing category ID' => ['category', 999999999],
    'missing tag ID' => ['tag', '999999999'],
    'category array' => ['category', [1]],
    'tag boolean' => ['tag', true],
]);

it('creates an unpublished untitled draft', function () {
    $post = ($this->createDraft)();

    expect($post->published)->toBeFalsy();
});

it('saves the Post fields', function () {
    $post = ($this->createDraft)();

    ($this->fillPost)($post)->assertOk();
    $post->refresh();

    expect($post->author)->toBe('Byline')
        ->and((string) $post->publish_end_date)->toBe('2027-01-10 10:00:00');
});

it('displays the saved fields, cover image and SEO settings on the edit form', function () {
    $post = ($this->createDraft)();
    ($this->fillPost)($post)->assertOk();

    $edit = $this->twillRequest('GET', "posts/{$post->id}/edit", json: false);

    $edit->assertOk();
    foreach (['A short intro', 'Byline', 'Search title', 'Cover image', 'SEO Settings'] as $text) {
        expect((string) $edit->getContent())->toContain($text);
    }
});

it('updates the Post through the native feature toggle', function () {
    $post = ($this->createDraft)();

    $this->twillRequest('PUT', 'posts/feature', ['id' => $post->id, 'active' => false])->assertOk();

    expect($post->fresh()->featured)->toBeTruthy();
});

it('rejects an overlong byline', function () {
    $post = ($this->createDraft)();

    $this->twillRequest('PUT', "posts/{$post->id}", ['author' => str_repeat('x', 256)])->assertStatus(422);
});

it('previews and restores an earlier revision with its body, blocks, categories and tags', function () {
    $post = ($this->createDraft)();
    $posts = app(PostRepository::class);
    $category = app(PostCategoryRepository::class)->create(['title' => ['en' => 'Earlier category'], 'languages' => $this->languages]);
    $tag = app(PostTagRepository::class)->create(['title' => ['en' => 'Earlier tag'], 'languages' => $this->languages]);
    $posts->update($post->id, [
        'title' => ['en' => 'Earlier title'],
        'content' => ['en' => '<p>Earlier body</p>'],
        'languages' => $this->languages,
        'browsers' => ['categories' => [['id' => $category->id]]],
        'post_tag_selection' => [['id' => $tag->id]],
        'blocks' => [[
            'id' => 10000001,
            'type' => TwillBlocks::findByName('group')->component,
            'editor_name' => 'after_content',
            'content' => [],
            'blocks' => [],
            'browsers' => [],
        ]],
    ]);
    $revision = $post->revisions()->reorder('id', 'desc')->firstOrFail();
    $posts->update($post->id, [
        'title' => ['en' => 'Replacement title'], 'languages' => $this->languages, 'blocks' => [], 'browsers' => [], 'post_tag_selection' => [],
    ]);

    $preview = $this->twillRequest('PUT', "posts/preview/{$post->id}", ['revisionId' => $revision->id, 'activeLanguage' => 'en'], json: false);
    $preview->assertOk();
    expect((string) $preview->getContent())->toContain('Earlier body');

    $this->twillRequest('GET', "posts/restoreRevision/{$post->id}?revisionId={$revision->id}", json: false)->assertOk();
    $restored = $posts->previewForRevision($post->id, $revision->id);
    expect($restored->title)->toBe('Earlier title')
        ->and($restored->content)->toBe('<p>Earlier body</p>')
        ->and($restored->blocks->count())->toBe(1)
        ->and($restored->categories->pluck('id')->all())->toBe([$category->id])
        ->and($posts->getFormFields($restored)['post_tag_selection'])->toBe([['id' => $tag->id]]);

    $this->twillRequest('PUT', "posts/{$post->id}", json_decode($revision->payload, true) + ['cmsSaveType' => 'restore'])->assertOk();
    $post->refresh();
    expect($post->title)->toBe('Earlier title')
        ->and($post->content)->toBe('<p>Earlier body</p>')
        ->and($post->blocks()->count())->toBe(1)
        ->and($post->mainCategory()?->id)->toBe($category->id)
        ->and($post->postTags->modelKeys())->toBe([$tag->id]);
});

it('rejects a publish end date before the start date and keeps the stored schedule', function () {
    $post = ($this->createDraft)();
    ($this->fillPost)($post)->assertOk();

    $this->twillRequest('PUT', "posts/{$post->id}", [
        'languages' => $this->languages,
        'publish_start_date' => '2027-02-10 10:00:00',
        'publish_end_date' => '2027-02-01 10:00:00',
    ])->assertStatus(422)->assertJsonValidationErrors('publish_end_date', responseKey: null);

    expect((string) $post->fresh()->publish_end_date)->toStartWith('2027-01-10 10:00');
});

it('accepts open-ended schedules', function (?string $start, ?string $end) {
    $post = ($this->createDraft)();

    $this->twillRequest('PUT', "posts/{$post->id}", [
        'languages' => $this->languages,
        'publish_start_date' => $start,
        'publish_end_date' => $end,
    ])->assertOk();
})->with([
    'start only' => ['2027-02-10 10:00:00', null],
    'end only' => [null, '2027-02-01 10:00:00'],
    'same moment' => ['2027-02-10 10:00:00', '2027-02-10 10:00:00'],
]);

it('rejects an edited slug outside the slug format', function (string $slug) {
    $post = ($this->createDraft)();

    $this->twillRequest('PUT', "posts/{$post->id}", [
        'title' => ['en' => 'Hello'],
        'slug' => ['en' => $slug],
        'languages' => $this->languages,
    ])->assertStatus(422)->assertJsonValidationErrors('slug.en', responseKey: null);
})->with(['Hello World!', 'trailing-', 'UPPER']);

<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);
    $this->languages = [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]];
    $this->createCategory = function (string $title, ?int $parent = null): PostCategory {
        $this->twillRequest('POST', 'postCategories', [
            'title' => ['en' => $title],
            'description' => ['en' => 'Archive description'],
            'languages' => $this->languages,
            'parent_id' => $parent,
        ])->assertOk();

        return PostCategory::query()->latest('id')->firstOrFail();
    };
    $this->createCustomCategory = function (): PostCategory {
        $this->twillRequest('POST', 'postCategories', [
            'title' => ['en' => 'Custom category', 'vi' => 'Danh mục riêng'],
            'slug' => ['en' => 'custom-category', 'vi' => 'danh-muc-rieng'],
            'description' => ['en' => 'English details', 'vi' => 'Chi tiết'],
            'languages' => $this->languages,
        ])->assertOk();

        return PostCategory::query()->latest('id')->firstOrFail();
    };
});

it('renders the modal fields on the listing', function () {
    $listing = $this->twillRequest('GET', 'postCategories', json: false);

    $listing->assertOk();
    expect((string) $listing->getContent())
        ->toContain('<a17-modal-create')
        ->toContain("name: 'title'")
        ->toContain("name: 'slug'")
        ->toContain("name: 'description'");
});

it('generates unique slugs per locale across the hierarchy', function () {
    $parent = ($this->createCategory)('Parent');
    $first = ($this->createCategory)('Common title', $parent->id);
    $second = ($this->createCategory)('Common title');

    expect($first->getSlug('en'))->not->toBe('')
        ->not->toBe($second->getSlug('en'));
});

it('enables modal editing in the listing', function () {
    $parent = ($this->createCategory)('Parent');

    $response = $this->twillRequest('GET', 'postCategories');
    $response->assertOk();
    $row = collect($response->json('tableData') ?? [])->firstWhere('id', $parent->id);

    expect($row['editInModal'] ?? null)->not->toBeEmpty()
        ->and($row['updateUrl'] ?? null)->not->toBeEmpty();
});

it('hydrates title, slug and description in the edit modal', function () {
    $first = ($this->createCategory)('Common title', ($this->createCategory)('Parent')->id);

    $edit = $this->twillRequest('GET', "postCategories/{$first->id}/edit");
    $edit->assertOk();
    $fields = collect($edit->json('fields') ?? []);

    expect($fields->firstWhere('name', 'title')['value']['en'] ?? null)->toBe('Common title')
        ->and($fields->firstWhere('name', 'slug')['value']['en'] ?? null)->toBe($first->getSlug('en'))
        ->and($fields->firstWhere('name', 'description')['value']['en'] ?? null)->toBe('Archive description');
});

it('redirects away from a full-page edit form', function () {
    $category = ($this->createCategory)('Parent');

    $this->twillRequest('GET', "postCategories/{$category->id}/edit", json: false)->assertStatus(302);
});

it('creates a category with localized modal values', function () {
    $category = ($this->createCustomCategory)();

    expect($category->getActiveSlug('en')?->slug)->toBe('custom-category')
        ->and($category->getActiveSlug('vi')?->slug)->toBe('danh-muc-rieng')
        ->and($category->translate('vi', false)?->description)->toBe('Chi tiết');
});

it('rejects invalid category creation without saving', function (array $payload) {
    ($this->createCustomCategory)();
    $count = PostCategory::query()->count();

    $this->twillRequest('POST', 'postCategories', $payload + ['languages' => $this->languages])->assertStatus(422);

    expect(PostCategory::query()->count())->toBe($count);
})->with([
    'invalid slug' => [['title' => ['en' => 'Invalid'], 'slug' => ['en' => 'Invalid URL']]],
    'duplicate custom slug' => [['title' => ['en' => 'Another category'], 'slug' => ['en' => 'custom-category']]],
    'missing title' => [['slug' => ['en' => 'missing-title']]],
    'non-text description' => [['title' => ['en' => 'Invalid description'], 'description' => ['en' => ['not text']]]],
    'unknown parent' => [['title' => ['en' => 'Invalid parent'], 'parent_id' => 999999999]],
]);

it('does not treat a category as a duplicate of itself', function () {
    $category = ($this->createCustomCategory)();

    $this->twillRequest('PUT', "postCategories/{$category->id}", [
        'title' => ['en' => 'Custom category', 'vi' => 'Danh mục riêng'],
        'slug' => ['en' => 'custom-category', 'vi' => 'danh-muc-rieng'],
        'description' => ['en' => 'English details', 'vi' => 'Chi tiết'],
        'languages' => $this->languages,
    ])->assertOk();
});

it('rejects conflicting or malformed slug edits', function () {
    $first = ($this->createCategory)('Common title');
    $category = ($this->createCustomCategory)();

    $this->twillRequest('PUT', "postCategories/{$category->id}", [
        'title' => ['en' => 'Custom category'],
        'slug' => ['en' => $first->getSlug('en')],
        'languages' => $this->languages,
    ])->assertStatus(422);
    $this->twillRequest('PUT', "postCategories/{$category->id}", [
        'title' => ['en' => 'Custom category'],
        'slug' => ['en' => 'Not a slug'],
        'languages' => $this->languages,
    ])->assertStatus(422);

    expect($category->fresh()->getActiveSlug('en')?->slug)->toBe('custom-category');
});

it('enforces description and parent validation on edit', function () {
    $parent = ($this->createCategory)('Parent');
    $first = ($this->createCategory)('Common title', $parent->id);
    $category = ($this->createCustomCategory)();

    $this->twillRequest('PUT', "postCategories/{$category->id}", [
        'title' => ['en' => 'Custom category'],
        'description' => ['en' => ['not text']],
        'languages' => $this->languages,
    ])->assertStatus(422);
    $this->twillRequest('PUT', "postCategories/{$parent->id}", [
        'title' => ['en' => 'Parent'],
        'parent_id' => $first->id,
        'languages' => $this->languages,
    ])->assertStatus(422);

    expect($category->fresh()->translate('en', false)?->description)->toBe('English details')
        ->and($parent->fresh()->parent_id)->toBeNull();
});

it('persists modal edits', function () {
    $category = ($this->createCustomCategory)();

    $this->twillRequest('PUT', "postCategories/{$category->id}", [
        'title' => ['en' => 'Updated category', 'vi' => 'Danh mục mới'],
        'slug' => ['en' => 'updated-category', 'vi' => 'danh-muc-moi'],
        'description' => ['en' => 'Updated details', 'vi' => 'Mô tả mới'],
        'languages' => $this->languages,
    ])->assertOk();

    $category = $category->fresh();
    expect($category->getActiveSlug('en')?->slug)->toBe('updated-category')
        ->and($category->translate('vi', false)?->title)->toBe('Danh mục mới')
        ->and($category->translate('en', false)?->description)->toBe('Updated details');
});

it('shows an unpublished child with its ancestor path in the browser', function () {
    $first = ($this->createCategory)('Common title', ($this->createCategory)('Parent')->id);

    $browser = $this->twillRequest('GET', 'postCategories/browser');
    $browser->assertOk();
    $row = collect($browser->json('data') ?? [])->firstWhere('id', $first->id);

    expect($row['name'] ?? null)->toBe('Parent / Common title');
});

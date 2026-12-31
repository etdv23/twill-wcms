<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);
    $this->languages = [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]];
    $create = function (string $title, string $vietnameseTitle): PostTag {
        $this->twillRequest('POST', 'postTags', [
            'title' => ['en' => $title, 'vi' => $vietnameseTitle],
            'languages' => $this->languages,
        ])->assertOk();

        return PostTag::query()->latest('id')->firstOrFail();
    };
    $this->zulu = $create('Zulu', 'Chủ đề Zulu');
    $this->alpha = $create('Alpha', 'Chủ đề Alpha');
    $this->createCustomTag = function (): PostTag {
        $this->twillRequest('POST', 'postTags', [
            'title' => ['en' => 'Custom', 'vi' => 'Tùy chỉnh'],
            'slug' => ['en' => 'custom-url', 'vi' => 'duong-dan-rieng'],
            'languages' => $this->languages,
        ])->assertOk();

        return PostTag::query()->latest('id')->firstOrFail();
    };
});

it('keeps localized titles and distinct localized slugs', function () {
    expect($this->alpha->translate('vi', false)?->title)->toBe('Chủ đề Alpha')
        ->and($this->alpha->getSlug('vi'))->not->toBe($this->zulu->getSlug('vi'));
});

it('creates a tag with custom localized slugs', function () {
    $custom = ($this->createCustomTag)();

    expect($custom->getActiveSlug('en')?->slug)->toBe('custom-url')
        ->and($custom->getActiveSlug('vi')?->slug)->toBe('duong-dan-rieng');
});

it('rejects a duplicate title in any locale', function (array $title) {
    $count = PostTag::query()->count();

    $rejected = $this->twillRequest('POST', 'postTags', ['title' => $title, 'languages' => $this->languages]);

    $rejected->assertStatus(422);
    expect($rejected->json())->toHaveKey('title')
        ->and(PostTag::query()->count())->toBe($count);
})->with([
    'normalized English title' => [['en' => ' ALPHA ', 'vi' => 'New topic']],
    'accent-insensitive Vietnamese title' => [['en' => 'Different topic', 'vi' => 'Chu de Alpha']],
]);

it('rejects a duplicate custom slug instead of suffixing it', function () {
    ($this->createCustomTag)();
    $count = PostTag::query()->count();

    $duplicateSlug = $this->twillRequest('POST', 'postTags', [
        'title' => ['en' => 'Other title', 'vi' => 'Tiêu đề khác'],
        'slug' => ['en' => 'custom-url', 'vi' => 'other-url'],
        'languages' => $this->languages,
    ]);

    $duplicateSlug->assertStatus(422);
    expect($duplicateSlug->json())->toHaveKey('slug')
        ->and(PostTag::query()->count())->toBe($count);
});

it('rejects an invalid custom slug', function () {
    $count = PostTag::query()->count();

    $this->twillRequest('POST', 'postTags', [
        'title' => ['en' => 'Invalid URL', 'vi' => 'URL không hợp lệ'],
        'slug' => ['en' => 'Invalid URL', 'vi' => 'url-hop-le'],
        'languages' => $this->languages,
    ])->assertStatus(422);

    expect(PostTag::query()->count())->toBe($count);
});

it('lists tags alphabetically with modal editing and no publication actions', function () {
    $response = $this->twillRequest('GET', 'postTags');
    $response->assertOk();
    $rows = collect($response->json('tableData') ?? []);
    $row = $rows->firstWhere('id', $this->alpha->id);

    expect($rows->pluck('id')->filter(fn (int $id): bool => in_array($id, [$this->alpha->id, $this->zulu->id], true))->values()->all())
        ->toBe([$this->alpha->id, $this->zulu->id])
        ->and(Route::has('twill.postTags.publish'))->toBeFalse()
        ->and(Route::has('twill.postTags.bulkPublish'))->toBeFalse()
        ->and($row['editInModal'] ?? null)->not->toBeEmpty()
        ->and($row['updateUrl'] ?? null)->not->toBeEmpty();
});

it('provides translated title and slug fields on the listing', function () {
    $listing = $this->twillRequest('GET', 'postTags', json: false);

    $listing->assertOk();
    expect((string) $listing->getContent())
        ->toContain('<a17-modal-create')
        ->toContain('<a17-locale')
        ->toContain("name: 'title'")
        ->toContain("name: 'slug'");
});

it('loads the translated title and slug in the edit modal', function () {
    $edit = $this->twillRequest('GET', "postTags/{$this->alpha->id}/edit");
    $edit->assertOk();
    $fields = collect($edit->json('fields') ?? []);

    expect($fields->firstWhere('name', 'title')['value']['en'])->toBe('Alpha')
        ->and($fields->firstWhere('name', 'title')['value']['vi'])->toBe('Chủ đề Alpha')
        ->and($fields->firstWhere('name', 'slug')['value']['en'])->toBe('alpha');
});

it('redirects away from a full-page edit form', function () {
    $this->twillRequest('GET', "postTags/{$this->alpha->id}/edit", json: false)->assertStatus(302);
});

it('rejects editing a tag into a duplicate title', function () {
    $this->twillRequest('PUT', "postTags/{$this->zulu->id}", [
        'title' => ['en' => 'Zulu', 'vi' => 'Chủ đề Alpha'],
        'languages' => $this->languages,
    ])->assertStatus(422);

    expect($this->zulu->fresh()->translate('vi', false)?->title)->toBe('Chủ đề Zulu');
});

it('rejects editing a tag into a duplicate localized slug', function () {
    ($this->createCustomTag)();

    $this->twillRequest('PUT', "postTags/{$this->zulu->id}", [
        'title' => ['en' => 'Zulu', 'vi' => 'Chủ đề Zulu'],
        'slug' => ['en' => 'zulu', 'vi' => 'duong-dan-rieng'],
        'languages' => $this->languages,
    ])->assertStatus(422);

    expect($this->zulu->fresh()->getActiveSlug('vi')?->slug)->toBe('chu-de-zulu');
});

it('does not treat a tag as a duplicate of itself', function () {
    $this->twillRequest('PUT', "postTags/{$this->alpha->id}", [
        'title' => ['en' => 'Alpha', 'vi' => 'Chủ đề Alpha'],
        'slug' => ['en' => 'alpha', 'vi' => 'chu-de-alpha'],
        'languages' => $this->languages,
    ])->assertOk();
});

it('persists modal title and custom slug edits and updates the frontend lookup', function () {
    $this->twillRequest('PUT', "postTags/{$this->alpha->id}", [
        'title' => ['en' => 'Updated Alpha', 'vi' => 'Đã sửa'],
        'slug' => ['en' => 'alpha-custom', 'vi' => 'da-sua-custom'],
        'languages' => $this->languages,
    ])->assertOk();

    $alpha = $this->alpha->fresh();
    expect($alpha->translate('en', false)?->title)->toBe('Updated Alpha')
        ->and($alpha->translate('vi', false)?->title)->toBe('Đã sửa')
        ->and($alpha->getActiveSlug('en')?->slug)->toBe('alpha-custom')
        ->and($alpha->getActiveSlug('vi')?->slug)->toBe('da-sua-custom');

    app()->setLocale('en');
    expect(PostTag::query()->forSlug('alpha-custom')->first()?->id)->toBe($this->alpha->id)
        ->and(PostTag::query()->forSlug('alpha')->exists())->toBeFalse();
});

<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);
    $this->english = ['value' => 'en', 'published' => true];
    $draftFields = ['languages' => [$this->english, ['value' => 'vi', 'published' => false]]];
    $this->validFields = ['title' => ['en' => 'Valid post'], 'slug' => ['en' => 'valid-post']] + $draftFields;
    $posts = app(PostRepository::class);
    $this->invalid = $posts->create(['title' => ['en' => '  ']] + $draftFields);
    $this->valid = $posts->create($this->validFields);
});

it('rejects publishing a blank title with a locale-specific error', function () {
    $toggle = $this->twillRequest('PUT', 'posts/publish', ['id' => $this->invalid->id, 'active' => false]);

    expect((string) $toggle->getContent())->toContain('title for en')
        ->and($this->invalid->fresh()->published)->toBeFalsy();
});

it('rolls back a mixed bulk publication', function () {
    $this->twillRequest('POST', 'posts/bulkPublish', ['ids' => "{$this->valid->id},{$this->invalid->id}", 'publish' => true]);

    expect(Post::query()->whereKey([$this->valid->id, $this->invalid->id])->where('published', true)->exists())->toBeFalse();
});

it('saves a valid scheduled Post without a body but hides it before its start date', function () {
    $this->twillRequest('PUT', "posts/{$this->valid->id}", [
        'published' => true,
        'publish_start_date' => now()->addYear()->toDateTimeString(),
    ] + $this->validFields)->assertOk();

    expect($this->valid->fresh()->published)->toBeTruthy()
        ->and(Post::query()->whereKey($this->valid->id)->publishedInListings()->exists())->toBeFalse();
});

it('keeps the previous state when a publication edit fails', function () {
    $this->twillRequest('PUT', "posts/{$this->valid->id}", [
        'published' => true,
        'publish_start_date' => now()->addYear()->toDateTimeString(),
    ] + $this->validFields)->assertOk();

    $this->twillRequest('PUT', "posts/{$this->valid->id}", ['slug' => ['en' => '']] + $this->validFields)->assertStatus(422);
    $this->twillRequest('PUT', "posts/{$this->valid->id}", [
        'languages' => [$this->english, ['value' => 'vi', 'published' => true]],
    ] + $this->validFields)->assertStatus(422);

    expect($this->valid->fresh()->getSlug('en'))->toBe('valid-post')
        ->and($this->valid->fresh()->translate('vi', false)?->active)->toBeFalsy();
});

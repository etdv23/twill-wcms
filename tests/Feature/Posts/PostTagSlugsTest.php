<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostTagRepository;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config(['translatable.locales' => ['en', 'vi']]);
    $this->languages = [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]];
    $this->tags = app(PostTagRepository::class);
    $this->tag = $this->tags->create([
        'title' => ['en' => 'Route News 9163', 'vi' => 'Tin tức 9163'],
        'languages' => $this->languages,
    ]);
    $this->post = app(PostRepository::class)->create([
        'title' => ['en' => 'Story for tag'],
        'languages' => [['value' => 'en', 'published' => true]],
        'post_tag_selection' => [['id' => $this->tag->id]],
    ]);
    $this->renameTag = fn () => $this->tags->update($this->tag->id, [
        'title' => ['en' => 'Updated Route News 9163', 'vi' => 'Tin tức 9163'],
        'languages' => $this->languages,
    ]);
});

it('indexes tag slug lookups and reverse post lookups', function () {
    expect(Schema::hasIndex('post_tag_slugs', 'post_tag_slugs_locale_slug_active_deleted_index'))->toBeTrue()
        ->and(Schema::hasIndex('post_post_tag', 'post_post_tag_tag_post_index'))->toBeTrue();
});

it('resolves the English slug to the tag and its Post', function () {
    app()->setLocale('en');

    expect($this->tag->getActiveSlug('en')?->slug)->toBe('route-news-9163')
        ->and(PostTag::query()->forSlug('route-news-9163')->first()?->id)->toBe($this->tag->id)
        ->and($this->tag->posts()->pluck('posts.id')->all())->toBe([$this->post->id]);
});

it('looks up tag slugs in the requested locale', function () {
    app()->setLocale('vi');

    expect($this->tag->getActiveSlug('vi')?->slug)->toBe('tin-tuc-9163')
        ->and(PostTag::query()->forSlug('tin-tuc-9163')->first()?->id)->toBe($this->tag->id)
        ->and(PostTag::query()->forSlug('route-news-9163')->exists())->toBeFalse();
});

it('updates the active slug when the tag is renamed', function () {
    ($this->renameTag)();
    app()->setLocale('en');

    expect(PostTag::query()->forSlug('route-news-9163')->exists())->toBeFalse()
        ->and(PostTag::query()->forSlug('updated-route-news-9163')->first()?->id)->toBe($this->tag->id);
});

it('hides a deleted tag and restores it without its Post assignments', function () {
    ($this->renameTag)();
    app()->setLocale('en');

    $this->tag->delete();

    expect(PostTag::query()->forSlug('updated-route-news-9163')->exists())->toBeFalse()
        ->and($this->post->postTags()->exists())->toBeFalse();

    $this->tag->restore();

    expect(PostTag::query()->forSlug('updated-route-news-9163')->first()?->id)->toBe($this->tag->id)
        ->and($this->tag->posts()->exists())->toBeFalse();
});

it('leaves no resolvable slug after purging the tag', function () {
    ($this->renameTag)();
    app()->setLocale('en');

    $this->tags->delete($this->tag->id);
    $this->tags->forceDelete($this->tag->id);

    expect(PostTag::withTrashed()->find($this->tag->id))->toBeNull()
        ->and(PostTag::query()->forSlug('updated-route-news-9163')->exists())->toBeFalse();
});

<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostTagRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function postsTagTitled(iterable $tags, string $title): ?PostTag
{
    return collect($tags)->first(static fn (PostTag $tag): bool => $tag->translate('en', false)?->title === $title);
}

beforeEach(function () {
    config(['translatable.locales' => ['en', 'vi']]);
    $this->posts = app(PostRepository::class);
    $this->fields = ['title' => ['en' => 'Story'], 'languages' => [['value' => 'en', 'published' => true]]];
    DB::table('post_tags')->insert(['id' => 2024]);
    $this->post = $this->posts->create($this->fields + ['post_tag_selection' => [
        ['id' => 2024], ['name' => 'Café'], ['name' => 'cafe'], ['name' => '2024'],
    ]]);
    $this->assignedTags = fn () => $this->post->postTags()->with('translations')->get();
});

it('round-trips inline tag names, existing IDs and per-locale titles', function () {
    $tags = ($this->assignedTags)();
    $cafe = postsTagTitled($tags, 'Café');

    expect($tags->count())->toBe(3)
        ->and($cafe?->translate('vi', false)?->title)->toBe('Café')
        ->and($cafe->translate('vi', false)->active)->toBeTruthy()
        ->and(postsTagTitled($tags, '2024')?->id)->not->toBe(2024);
});

it('reuses an existing tag for a case- and accent-normalized name', function () {
    $cafe = postsTagTitled(($this->assignedTags)(), 'Café');

    $other = $this->posts->create($this->fields + ['post_tag_selection' => [['name' => ' CAFE ']]]);

    expect($other->postTags()->pluck('post_tags.id')->all())->toBe([$cafe->id]);
});

it('rejects an invalid inline tag without changing assignments', function (string $invalidName) {
    $count = PostTag::query()->count();

    expect(fn () => $this->posts->update($this->post->id, $this->fields + ['post_tag_selection' => [['name' => 'Rolled back'], ['name' => $invalidName]]]))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('post_tag_selection');
        });

    expect(PostTag::query()->count())->toBe($count)
        ->and($this->post->postTags()->count())->toBe(3);
})->with([
    'empty' => [''],
    'too long' => [str_repeat('x', 201)],
    'punctuation only' => ['!!!'],
]);

it('does not create inline tags when publication validation fails', function () {
    $count = PostTag::query()->count();

    expect(fn () => $this->posts->update($this->post->id, ['published' => true, 'title' => ['en' => ''], 'post_tag_selection' => [['name' => 'Rolled back']]] + $this->fields))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('title.en');
        });

    expect(PostTag::query()->count())->toBe($count)
        ->and($this->post->postTags()->count())->toBe(3);
});

it('reuses a tag by its title after its slug was changed', function () {
    $news = app(PostTagRepository::class)->create([
        'title' => ['en' => 'News', 'vi' => 'Tin tức'],
        'slug' => ['en' => 'updates', 'vi' => 'tin-tuc'],
        'languages' => [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]],
    ]);
    $count = PostTag::query()->count();

    $other = $this->posts->create($this->fields + ['post_tag_selection' => [['name' => 'News']]]);

    expect($news->fresh()->getActiveSlug('en')?->slug)->toBe('updates')
        ->and($other->postTags()->pluck('post_tags.id')->all())->toBe([$news->id])
        ->and(PostTag::query()->count())->toBe($count);
});

it('keeps the indexed title key in sync with the title', function () {
    $tag = app(PostTagRepository::class)->create([
        'title' => ['en' => ' Product News! '],
        'languages' => [['value' => 'en', 'published' => true]],
    ]);

    expect(DB::table('post_tag_translations')->where('post_tag_id', $tag->id)->where('locale', 'en')->value('title_key'))
        ->toBe('product-news');
});

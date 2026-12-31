<?php

use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostTagRepository;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config(['translatable.locales' => ['en', 'vi']]);
    $languages = [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]];
    $this->posts = app(PostRepository::class);
    $this->categories = app(PostCategoryRepository::class);
    $this->tags = app(PostTagRepository::class);
    $this->post = $this->posts->create([
        'title' => ['en' => 'News story', 'vi' => 'Tin mới'],
        'excerpt' => ['en' => 'A short summary'],
        'content' => ['vi' => '<p>Nội dung</p>'],
        'author' => 'Editor',
        'languages' => $languages,
    ])->fresh();
    $this->first = $this->categories->create(['title' => ['en' => 'First'], 'languages' => $languages]);
    $this->second = $this->categories->create(['title' => ['en' => 'Second'], 'languages' => $languages]);
    $this->tag = $this->tags->create(['title' => ['en' => 'Topic'], 'languages' => $languages]);
    $this->post->categories()->sync([$this->second->id => ['position' => 2], $this->first->id => ['position' => 1]]);
    $this->post->postTags()->sync([$this->tag->id]);
});

it('round-trips Post attributes, translations and slugs', function () {
    expect($this->post->translate('vi', false)?->content)->toBe('<p>Nội dung</p>')
        ->and($this->post->getSlug('en'))->toBe('news-story')
        ->and($this->post->translate('en', false)?->excerpt)->toBe('A short summary')
        ->and($this->post->author)->toBe('Editor');
});

it('retains the category pivot order', function () {
    expect($this->post->mainCategory()?->id)->toBe($this->first->id)
        ->and($this->post->categories->modelKeys())->toBe([$this->first->id, $this->second->id]);
});

it('removes assignments of deleted taxonomy and promotes the next category', function () {
    $this->categories->delete($this->first->id);
    $this->tags->delete($this->tag->id);
    $this->categories->restore($this->first->id);
    $this->tags->restore($this->tag->id);
    $this->post->refresh();

    expect($this->post->mainCategory()?->id)->toBe($this->second->id)
        ->and($this->post->postTags()->exists())->toBeFalse();
});

it('keeps classifications when a Post is soft-deleted and restored', function () {
    $this->posts->delete($this->post->id);
    $this->posts->restore($this->post->id);

    expect($this->post->postTags()->exists())->toBeTrue()
        ->and($this->post->categories()->exists())->toBeTrue();
});

it('cleans up relationships but keeps taxonomy when a Post is purged', function () {
    $this->posts->delete($this->post->id);
    $this->posts->forceDelete($this->post->id);

    expect(DB::table('post_post_category')->where('post_id', $this->post->id)->exists())->toBeFalse()
        ->and(DB::table('post_post_tag')->where('post_id', $this->post->id)->exists())->toBeFalse()
        ->and($this->tag->fresh())->not->toBeNull()
        ->and($this->second->fresh())->not->toBeNull();
});

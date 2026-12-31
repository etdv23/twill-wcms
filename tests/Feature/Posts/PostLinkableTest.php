<?php

use A17\Twill\Facades\TwillUtil;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Posts\Linkables\PostLinkableModule;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

beforeEach(function () {
    config(['translatable.locales' => ['en', 'vi'], 'app.url' => 'https://example.test']);
    app()->setLocale('en');
    $this->registry = app(LinkableModuleRegistry::class);
    $this->adapter = $this->registry->forModel(Post::class);
    $this->createPost = fn (): Post => app(PostRepository::class)->create([
        'published' => true,
        'title' => ['en' => 'Post link'],
        'languages' => [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => false]],
    ])->fresh();
    $this->storedLink = fn (Post $post): string => '#twillInternalLink::'.$post->getMorphClass().'#'.$post->id;
});

it('registers Posts as a linkable module', function () {
    expect($this->adapter)->toBeInstanceOf(PostLinkableModule::class)
        ->and(array_column($this->registry->browserEndpoints(), 'label'))->toContain('Posts');
});

it('uses the Post prefix in admin, menu links and rich-text links', function (
    ?string $override,
    string $adminBase,
    string $path,
) {
    if ($override !== null) {
        config(['twill-wcms.posts.url_prefix' => $override]);
    }
    $this->actingAsTwillSuperadmin();
    $post = ($this->createPost)();

    $this->twillRequest('GET', "posts/{$post->id}/edit", json: false)
        ->assertOk()
        ->assertViewHas('baseUrl', 'https://example.test/{preview}/'.$adminBase);

    expect($this->adapter->url($post, 'en'))->toBe($path)
        ->and(TwillUtil::parseInternalLinks(($this->storedLink)($post)))->toBe($path)
        ->and($this->adapter->url($post, 'vi'))->toBeNull();
})->with([
    'package default' => [null, 'blog/', '/blog/post-link'],
    'slash-wrapped override' => ['/news/', 'news/', '/news/post-link'],
    'explicit site root' => ['', '', '/post-link'],
]);

it('does not treat a scheduled Post as available before its start date', function () {
    $post = ($this->createPost)();
    $post->publish_start_date = now()->addDay();
    $post->save();

    expect($this->adapter->isAvailable($post, 'en'))->toBeFalse()
        ->and(TwillUtil::parseInternalLinks(($this->storedLink)($post)))->not->toBe('/blog/post-link');
});

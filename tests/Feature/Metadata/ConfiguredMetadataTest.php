<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);
});

it('stores and reads a key declared in the host configuration', function () {
    config(['twill-wcms.posts.metadata' => ['_noindex' => ['translated' => false, 'type' => 'boolean']]]);
    $languages = [['value' => 'en', 'published' => true]];

    $this->twillRequest('POST', 'posts', ['title' => ['en' => 'Configured metadata'], 'languages' => $languages])->assertOk();
    $post = Post::query()->latest('id')->firstOrFail();
    $this->twillRequest('PUT', "posts/{$post->id}", ['languages' => $languages, '_noindex' => true])->assertOk();

    expect(Post::query()->findOrFail($post->id)->metadataValue('_noindex', 'vi'))->toBeTrue();
});

it('rejects a configured key with an unknown type, naming the key', function () {
    config(['twill-wcms.pages.metadata' => ['_published_on' => ['type' => 'date']]]);

    app(MetadataRegistry::class)->validateConfigured();
})->throws(InvalidArgumentException::class, '_published_on');

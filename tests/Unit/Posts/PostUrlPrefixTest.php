<?php

use Etdv\Wcms\Twill\Capsules\Posts\Support\PostUrl;

it('defaults the Post link prefix to blog', function () {
    expect(PostUrl::prefix())->toBe('blog');
});

it('normalizes slashes around a configured Post link prefix', function (string $prefix) {
    config(['twill-wcms.posts.url_prefix' => $prefix]);

    expect(PostUrl::prefix())->toBe('news');
})->with(['news', '/news/', '//news//']);

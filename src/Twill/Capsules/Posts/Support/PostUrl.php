<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Support;

final class PostUrl
{
    public static function prefix(): string
    {
        return trim(config('twill-wcms.posts.url_prefix'), '/');
    }
}

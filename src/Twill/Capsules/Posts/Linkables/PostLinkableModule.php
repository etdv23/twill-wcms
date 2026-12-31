<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Linkables;

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Illuminate\Database\Eloquent\Model;

final class PostLinkableModule implements LinkableModule
{
    public function modelClass(): string
    {
        return Post::class;
    }

    public function label(): string
    {
        return 'Posts';
    }

    public function moduleName(): string
    {
        return 'posts';
    }

    public function eagerLoads(): array
    {
        return ['translations', 'slugs'];
    }

    public function isAvailable(Model $model, string $locale): bool
    {
        return $this->url($model, $locale) !== null;
    }

    public function url(Model $model, string $locale): ?string
    {
        return $model instanceof Post ? $model->publicUrl($locale) : null;
    }
}

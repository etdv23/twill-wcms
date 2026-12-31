<?php

namespace Etdv\Wcms\Database\Seeders\Support;

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class DemoContent
{
    /**
     * Restore mass-assignment guards during `db:seed`: Twill passes all form fields to the model
     * and relies on its fillable list to discard fields that aren't columns.
     */
    public static function seed(callable $callback): void
    {
        $wasUnguarded = Model::isUnguarded();
        Model::reguard();

        try {
            DB::transaction($callback(...));
        } finally {
            Model::unguard($wasUnguarded);
        }
    }

    public static function page(string $slug): Page
    {
        return Page::query()->whereHas('slugs', self::activeSlug($slug))->firstOrFail();
    }

    public static function post(string $slug): Post
    {
        return Post::query()->whereHas('slugs', self::activeSlug($slug))->firstOrFail();
    }

    public static function category(string $slug): PostCategory
    {
        return PostCategory::query()->whereHas('slugs', self::activeSlug($slug))->firstOrFail();
    }

    /**
     * @param  class-string<Page|Post|PostCategory>  $model
     */
    public static function exists(string $model, string $slug): bool
    {
        return $model::query()->whereHas('slugs', self::activeSlug($slug))->exists();
    }

    /**
     * The language switches of a form, with only the given locales published.
     *
     * @param  list<string>  $published
     * @return list<array{value: string, published: bool}>
     */
    public static function languages(array $published = ['en']): array
    {
        return array_map(
            static fn (string $locale): array => ['value' => $locale, 'published' => in_array($locale, $published, true)],
            getLocales(),
        );
    }

    /**
     * @return array{id: int, endpointType: string}
     */
    public static function item(Model $model): array
    {
        return ['id' => $model->getKey(), 'endpointType' => $model->getMorphClass()];
    }

    private static function activeSlug(string $slug): \Closure
    {
        return static fn ($query) => $query->where('active', true)->where('slug', $slug);
    }
}

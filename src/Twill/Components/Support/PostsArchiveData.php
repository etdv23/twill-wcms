<?php

namespace Etdv\Wcms\Twill\Components\Support;

use Illuminate\Support\Carbon;

final class PostsArchiveData
{
    public const SOURCE_SELECTED = 'selected';

    public const SOURCE_CATEGORY = 'category';

    public const SOURCE_FEATURED = 'featured';

    public const SOURCES = [
        self::SOURCE_SELECTED => 'Selected posts',
        self::SOURCE_CATEGORY => 'Category',
        self::SOURCE_FEATURED => 'Featured posts',
    ];

    public const COUNTED_SOURCES = [self::SOURCE_CATEGORY, self::SOURCE_FEATURED];

    public const LAYOUTS = [
        'grid' => ['label' => 'Grid', 'classes' => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3'],
        'vertical' => ['label' => 'Vertical list', 'classes' => 'grid-cols-1'],
    ];

    public const DEFAULT_LAYOUT = 'grid';

    /** Twill builds the edit links of browser items from the field name, so these match the module names. */
    public const POSTS_FIELD = 'posts';

    public const CATEGORY_FIELD = 'postCategories';

    public static function source(mixed $value): string
    {
        return BlockPresentation::choice($value, array_keys(self::SOURCES), self::SOURCE_SELECTED);
    }

    /**
     * @param  array{
     *     title?: mixed,
     *     description?: mixed,
     *     layout?: mixed,
     *     anchor?: mixed,
     *     classes?: mixed,
     *     padding?: array<string, mixed>,
     *     margin?: array<string, mixed>,
     *     parentEditor?: ?string,
     * }  $values
     * @param  iterable<int, array<string, mixed>>  $posts  Each with `url`, `title`, `excerpt`, `date`, `image` and `imageAlt`.
     * @return array{
     *     title: ?string,
     *     description: ?string,
     *     anchor: ?string,
     *     classes: string,
     *     listClasses: string,
     *     headingLevel: int,
     *     posts: list<array{url: string, title: string, excerpt: ?string, date: ?Carbon, image: ?string, imageAlt: string}>,
     * }
     */
    public static function prepare(array $values, iterable $posts = []): array
    {
        $title = self::text($values['title'] ?? null);
        $description = self::text($values['description'] ?? null) ?? '';

        return [
            'title' => $title,
            'description' => BlockPresentation::hasReadableText($description) ? $description : null,
            'anchor' => BlockPresentation::anchor($values['anchor'] ?? null),
            'classes' => implode(' ', [
                'wcms-block twill-block-posts-archive',
                ...Spacing::wrapperClasses($values),
                ...BlockPresentation::additionalClasses($values['classes'] ?? null),
            ]),
            'listClasses' => 'grid list-none gap-6 p-0 '.self::LAYOUTS[BlockPresentation::choice($values['layout'] ?? null, array_keys(self::LAYOUTS), self::DEFAULT_LAYOUT)]['classes'],
            'headingLevel' => $title === null ? 2 : 3,
            'posts' => self::cards($posts),
        ];
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $posts
     * @return list<array{url: string, title: string, excerpt: ?string, date: ?Carbon, image: ?string, imageAlt: string}>
     */
    private static function cards(iterable $posts): array
    {
        $cards = [];

        foreach ($posts as $post) {
            $url = self::text($post['url'] ?? null);
            if ($url === null) {
                continue;
            }

            $cards[] = [
                'url' => $url,
                'title' => self::text($post['title'] ?? null) ?? $url,
                'excerpt' => self::text($post['excerpt'] ?? null),
                'date' => filled($post['date'] ?? null) ? Carbon::parse($post['date']) : null,
                'image' => self::text($post['image'] ?? null),
                'imageAlt' => self::text($post['imageAlt'] ?? null) ?? '',
            ];
        }

        return $cards;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}

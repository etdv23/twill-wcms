<?php

namespace Etdv\Wcms\Database\Seeders\Support;

use A17\Twill\Facades\TwillBlocks;
use Illuminate\Database\Eloquent\Model;

/**
 * Mirror Twill's submitted block shape. String text is English; a locale map supplies translations.
 */
final class Blocks
{
    private static int $id = 0;

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, list<array<string, mixed>>>  $blocks
     * @param  array<string, list<array<string, mixed>>>  $medias
     * @param  array<string, list<array<string, mixed>>>  $browsers
     * @return array<string, mixed>
     */
    private static function make(string $name, array $content = [], array $blocks = [], array $medias = [], array $browsers = [], bool $isRepeater = false): array
    {
        return [
            'id' => ++self::$id,
            'type' => TwillBlocks::findByName($name)->component,
            'is_repeater' => $isRepeater,
            'editor_name' => 'default',
            'content' => array_filter($content, static fn (mixed $value): bool => $value !== null),
            'blocks' => $blocks,
            'medias' => $medias,
            'browsers' => $browsers,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function padding(string $prefix, int $y = 0, int $x = 0): array
    {
        return [
            "{$prefix}_padding_top" => "pt-{$y}",
            "{$prefix}_padding_right" => "pr-{$x}",
            "{$prefix}_padding_bottom" => "pb-{$y}",
            "{$prefix}_padding_left" => "pl-{$x}",
        ];
    }

    /**
     * @param  string|array<string, string>  $html
     * @return array<string, mixed>
     */
    public static function text(string|array $html): array
    {
        return self::make('text', ['richtext_text' => self::translated($html)]);
    }

    /**
     * @param  string|array<string, string>|null  $caption
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function image(string $image, string|array|null $caption = null, array $settings = []): array
    {
        return self::make('image', $settings + ['image_caption' => self::translated($caption)], medias: [
            'image_media' => DemoMedia::field([$image], self::imageCrops()),
        ]);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  list<array<string, mixed>>  $buttons
     * @param  list<string>  $gradient
     * @return array<string, mixed>
     */
    public static function banner(array $settings, array $buttons = [], ?string $sideImage = null, ?string $backgroundImage = null, array $gradient = []): array
    {
        foreach (['banner_surtitle', 'banner_title', 'banner_subtitle', 'banner_description'] as $field) {
            $settings[$field] = self::translated($settings[$field] ?? null);
        }

        return self::make(
            'banner',
            $settings + self::background('banner', $backgroundImage, $gradient) + self::padding('banner', 12, 6),
            ['banner_buttons' => $buttons, 'banner_gradient_colors' => self::gradient($gradient)],
            array_filter([
                'banner_side_image' => $sideImage ? DemoMedia::field([$sideImage], self::imageCrops()) : null,
                'banner_background_image' => $backgroundImage ? DemoMedia::field([$backgroundImage], self::imageCrops()) : null,
            ]),
        );
    }

    /**
     * @param  string|array<string, string>  $label
     * @param  string|Model  $destination  A custom URL, or content to link to.
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function button(string|array $label, string|Model $destination, array $settings = []): array
    {
        $labels = self::translated($label);
        $isContent = $destination instanceof Model;

        return self::make('button', $settings + [
            'label' => $labels,
            'destination_type' => $isContent ? 'entity' : 'url',
            'url' => $isContent ? null : array_fill_keys(array_keys($labels), $destination),
        ], browsers: $isContent ? ['linkables' => [DemoContent::item($destination)]] : [], isRepeater: true);
    }

    /**
     * @param  list<array<string, mixed>>  $buttons
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function buttonsGroup(array $buttons, array $settings = []): array
    {
        return self::make('buttons-group', $settings + self::padding('buttons_group', 4), ['buttons_group_buttons' => $buttons]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $settings
     * @param  list<string>  $gradient
     * @return array<string, mixed>
     */
    public static function group(array $items, array $settings = [], ?string $backgroundImage = null, array $gradient = []): array
    {
        return self::make(
            'group',
            $settings + self::background('group', $backgroundImage, $gradient),
            ['group_items' => $items, 'group_gradient_colors' => self::gradient($gradient)],
            $backgroundImage ? ['group_background_image' => DemoMedia::field([$backgroundImage], self::imageCrops())] : [],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $columns
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function grid(array $columns, array $settings = []): array
    {
        return self::make('grid', $settings + ['gap' => 'gap-8'] + self::padding('grid', 8), ['grid_items' => $columns]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function column(array $items, int $desktop, ?int $tablet = null, int $mobile = 1, array $settings = []): array
    {
        return self::make('grid-column', $settings + [
            'mobile_span' => 'col-span-'.$mobile,
            'tablet_span' => 'md:col-span-'.($tablet ?? $desktop),
            'desktop_span' => 'lg:col-span-'.$desktop,
        ], ['grid_column_items' => $items]);
    }

    /**
     * @param  list<string>  $images
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function gallery(array $images, string|array|null $title = null, string|array|null $description = null, array $settings = []): array
    {
        return self::make('gallery', $settings + [
            'gallery_title' => self::translated($title),
            'gallery_description' => self::translated($description),
            'gallery_presentation' => 'grid',
        ] + self::padding('gallery', 8), medias: ['gallery_images' => DemoMedia::field($images, self::imageCrops())]);
    }

    /**
     * @param  list<array{0: string|array<string, string>, 1: string|array<string, string>}>  $items  Titles and contents.
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function accordion(array $items, array $settings = []): array
    {
        return self::make('accordion', $settings + ['accordion_heading_level' => 'h3'] + self::padding('accordion', 8), [
            'accordion_items' => array_map(static fn (array $item): array => self::make('accordion_item', [
                'accordion_item_title' => self::translated($item[0]),
                'accordion_item_content' => self::translated($item[1]),
            ], isRepeater: true), $items),
        ]);
    }

    /**
     * @param  list<Model>  $posts
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function postsArchive(string $source, string|array|null $title = null, string|array|null $description = null, array $posts = [], ?Model $category = null, ?int $count = null, array $settings = []): array
    {
        return self::make('posts-archive', $settings + [
            'posts_archive_title' => self::translated($title),
            'posts_archive_description' => self::translated($description),
            'posts_archive_source' => $source,
            'posts_archive_count' => $count === null ? null : (string) $count,
        ] + self::padding('posts_archive', 8), browsers: array_filter([
            'posts' => array_map(DemoContent::item(...), $posts),
            'postCategories' => $category ? [DemoContent::item($category)] : [],
        ]));
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    public static function inEditor(string $editor, array $blocks): array
    {
        return array_map(static fn (array $block): array => ['editor_name' => $editor] + $block, $blocks);
    }

    /**
     * @param  list<string>  $gradient
     * @return array<string, string>
     */
    private static function background(string $prefix, ?string $image, array $gradient): array
    {
        return match (true) {
            $image !== null => ["{$prefix}_background_mode" => 'image', "{$prefix}_text_theme" => 'light'],
            $gradient !== [] => ["{$prefix}_background_mode" => 'gradient', "{$prefix}_text_theme" => 'light'],
            default => [],
        };
    }

    /**
     * @param  list<string>  $colours
     * @return list<array<string, mixed>>
     */
    private static function gradient(array $colours): array
    {
        return array_map(static fn (string $colour): array => self::make('gradient-color', ['color' => $colour], isRepeater: true), $colours);
    }

    /**
     * @param  string|array<string, string>|null  $text
     * @return array<string, string>|null
     */
    private static function translated(string|array|null $text): ?array
    {
        return is_string($text) ? ['en' => $text] : $text;
    }

    /**
     * @return array<string, array{name: string, ratio: float|int}>
     */
    private static function imageCrops(): array
    {
        return array_map(static fn (array $ratios): array => $ratios[0], config('twill-wcms.default_crops.image_media'));
    }
}

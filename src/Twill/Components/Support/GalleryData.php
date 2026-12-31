<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class GalleryData
{
    public const PRESENTATIONS = ['grid', 'carousel'];

    public const MAX_IMAGES = 20;

    /**
     * @param  array{
     *     title?: mixed,
     *     description?: mixed,
     *     presentation?: mixed,
     *     showControls?: mixed,
     *     showIndicators?: mixed,
     *     anchor?: mixed,
     *     classes?: mixed,
     *     padding?: array<string, mixed>,
     *     margin?: array<string, mixed>,
     *     parentEditor?: ?string,
     * }  $values
     * @param  iterable<int, array<string, mixed>>  $images  Each with `src`, `full`, `alt`, `caption`, `width` and `height`.
     * @return array{
     *     title: ?string,
     *     description: ?string,
     *     presentation: string,
     *     showControls: bool,
     *     showIndicators: bool,
     *     anchor: ?string,
     *     classes: string,
     *     images: array<int, array{src: string, full: string, alt: string, caption: ?string, width: ?int, height: ?int}>,
     * }
     */
    public static function prepare(array $values, iterable $images = []): array
    {
        $title = is_string($values['title'] ?? null) ? trim($values['title']) : '';
        $description = is_string($values['description'] ?? null) ? trim($values['description']) : '';
        $images = self::images($images);
        $hasNavigation = count($images) > 1;

        return [
            'title' => $title === '' ? null : $title,
            'description' => BlockPresentation::hasReadableText($description) ? $description : null,
            'presentation' => BlockPresentation::choice($values['presentation'] ?? null, self::PRESENTATIONS, 'grid'),
            'showControls' => $hasNavigation && self::enabled($values['showControls'] ?? null),
            'showIndicators' => $hasNavigation && self::enabled($values['showIndicators'] ?? null),
            'anchor' => BlockPresentation::anchor($values['anchor'] ?? null),
            'classes' => implode(' ', [
                'wcms-block twill-block-gallery',
                ...Spacing::wrapperClasses($values),
                ...BlockPresentation::additionalClasses($values['classes'] ?? null),
            ]),
            'images' => $images,
        ];
    }

    /**
     * A checkbox that was never saved counts as on; only explicit false-like values turn it off.
     */
    private static function enabled(mixed $value): bool
    {
        return ! in_array($value, [false, 0, '0'], true);
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $images
     * @return array<int, array{src: string, full: string, alt: string, caption: ?string, width: ?int, height: ?int}>
     */
    private static function images(iterable $images): array
    {
        $prepared = [];

        foreach ($images as $image) {
            $src = $image['src'] ?? null;
            if (! is_string($src) || trim($src) === '') {
                continue;
            }

            $full = $image['full'] ?? null;
            $caption = is_string($image['caption'] ?? null) ? trim($image['caption']) : '';

            $prepared[] = [
                'src' => $src,
                'full' => is_string($full) && trim($full) !== '' ? $full : $src,
                'alt' => is_string($image['alt'] ?? null) ? $image['alt'] : '',
                'caption' => $caption === '' ? null : $caption,
                'width' => self::dimension($image['width'] ?? null),
                'height' => self::dimension($image['height'] ?? null),
            ];

            if (count($prepared) === self::MAX_IMAGES) {
                break;
            }
        }

        return $prepared;
    }

    private static function dimension(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}

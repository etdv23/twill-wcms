<?php

namespace Etdv\Wcms\Database\Seeders\Support;

use A17\Twill\Models\Media;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * Generated landscape illustrations for demo content, so seeding needs no downloads or binary files in Git.
 *
 * Each image has a fixed path, so seeding again reuses the file and its media library entry.
 */
final class DemoMedia
{
    /** @var array<string, array{size: array{int, int}, sky: array{string, string}, hills: string, alt: string}> */
    private const IMAGES = [
        'ocean' => ['size' => [1600, 900], 'sky' => ['#0E7490', '#BAE6FD'], 'hills' => '#164E63', 'alt' => 'Blue hills under a pale sky'],
        'forest' => ['size' => [1600, 900], 'sky' => ['#4D7C0F', '#ECFCCB'], 'hills' => '#14532D', 'alt' => 'Green hills in morning light'],
        'sunset' => ['size' => [1600, 900], 'sky' => ['#BE185D', '#FED7AA'], 'hills' => '#4C0519', 'alt' => 'Dark hills at sunset'],
        'dusk' => ['size' => [1600, 900], 'sky' => ['#312E81', '#DDD6FE'], 'hills' => '#1E1B4B', 'alt' => 'Violet hills at dusk'],
        'sand' => ['size' => [1600, 900], 'sky' => ['#D97706', '#FEF3C7'], 'hills' => '#78350F', 'alt' => 'Sand dunes in warm light'],
        'slate' => ['size' => [1600, 900], 'sky' => ['#475569', '#E2E8F0'], 'hills' => '#0F172A', 'alt' => 'Grey hills in fog'],
        'panorama' => ['size' => [2000, 800], 'sky' => ['#0F766E', '#FDE68A'], 'hills' => '#134E4A', 'alt' => 'Wide view of hills at sunrise'],
        'portrait-coral' => ['size' => [900, 1200], 'sky' => ['#E11D48', '#FFE4E6'], 'hills' => '#881337', 'alt' => 'Tall view of coral hills'],
        'portrait-mint' => ['size' => [900, 1200], 'sky' => ['#059669', '#D1FAE5'], 'hills' => '#064E3B', 'alt' => 'Tall view of mint hills'],
        'square' => ['size' => [1000, 1000], 'sky' => ['#7C3AED', '#FCE7F3'], 'hills' => '#3B0764', 'alt' => 'Square view of purple hills'],
    ];

    /**
     * The value of a media field holding the given images, each with a centred crop per crop name.
     *
     * @param  list<string>  $images
     * @param  array<string, array{name: string, ratio: float|int}>  $crops  A ratio of 0 keeps the whole image.
     * @return list<array<string, mixed>>
     */
    public static function field(array $images, array $crops = ['default' => ['name' => 'default', 'ratio' => 0]]): array
    {
        return array_map(static function (string $image) use ($crops): array {
            $media = self::media($image);

            return [
                'id' => $media->id,
                'crops' => array_map(static fn (array $crop): array => [
                    'name' => $crop['name'],
                    ...self::centredCrop($media->width, $media->height, $crop['ratio']),
                ], $crops),
            ];
        }, $images);
    }

    /**
     * Match the editor's inline-image markup so seeded content can round-trip through it.
     */
    public static function inline(string $image, string $alignment = 'center', ?int $width = null): string
    {
        $media = self::media($image);
        $size = $width === null ? 'max-width: 100%; height: auto;' : "width: {$width}px; max-width: 100%; height: auto;";

        return sprintf(
            '<div data-wcms-image="" class="wcms-inline-image" style="text-align: %s;"><img src="/%s/%s?w=1200" alt="%s" style="%s"></div>',
            $alignment,
            trim((string) config('twill.glide.base_path', 'img'), '/'),
            $media->uuid,
            e($media->alt_text),
            $size,
        );
    }

    private static function media(string $image): Media
    {
        ['size' => [$width, $height], 'alt' => $alt] = self::IMAGES[$image];
        $filename = "demo-{$image}.jpg";
        $path = "demo/{$filename}";
        $disk = Storage::disk(config('twill.media_library.disk'));

        if (! $disk->exists($path)) {
            $disk->put($path, self::jpeg($image));
        }

        return Media::query()->where('uuid', $path)->first() ?? Media::query()->forceCreate([
            'uuid' => $path,
            'filename' => $filename,
            'width' => $width,
            'height' => $height,
            'alt_text' => $alt,
            'caption' => '',
        ]);
    }

    /**
     * @return array{x: int, y: int, width: int, height: int}
     */
    private static function centredCrop(int $width, int $height, float|int $ratio): array
    {
        $cropWidth = $ratio > 0 ? min($width, (int) round($height * $ratio)) : $width;
        $cropHeight = $ratio > 0 ? min($height, (int) round($width / $ratio)) : $height;

        return [
            'x' => intdiv($width - $cropWidth, 2),
            'y' => intdiv($height - $cropHeight, 2),
            'width' => $cropWidth,
            'height' => $cropHeight,
        ];
    }

    private static function jpeg(string $image): string
    {
        ['size' => [$width, $height], 'sky' => [$top, $bottom], 'hills' => $hills] = self::IMAGES[$image];
        $canvas = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            imageline($canvas, 0, $y, $width, $y, self::colour($canvas, $top, $bottom, $y / $height));
        }

        $sun = (int) (min($width, $height) * 0.28);
        imagefilledellipse($canvas, (int) ($width * 0.7), (int) ($height * 0.38), $sun, $sun, imagecolorallocatealpha($canvas, 255, 255, 255, 40));

        foreach ([[0.55, 0.65], [0.68, 0.35], [0.82, 0.0]] as $layer => [$horizon, $fade]) {
            $points = [];
            for ($x = 0; $x <= $width + 10; $x += 10) {
                $wave = sin($x / $width * M_PI * (2.2 + $layer) + $layer * 2) + 0.4 * sin($x / $width * M_PI * (5 + $layer));
                array_push($points, $x, (int) ($height * ($horizon + 0.07 * $wave)));
            }
            array_push($points, $width + 10, $height, 0, $height);
            imagefilledpolygon($canvas, $points, self::colour($canvas, $hills, $bottom, $fade));
        }

        ob_start();
        imagejpeg($canvas, null, 85);

        return (string) ob_get_clean();
    }

    private static function colour(GdImage $canvas, string $from, string $to, float $position): int
    {
        $from = sscanf($from, '#%02x%02x%02x');
        $to = sscanf($to, '#%02x%02x%02x');

        return imagecolorallocate($canvas, ...array_map(
            static fn (int $start, int $end): int => (int) round($start + ($end - $start) * $position),
            $from,
            $to,
        ));
    }
}

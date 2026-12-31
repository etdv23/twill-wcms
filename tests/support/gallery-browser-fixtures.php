<?php

use A17\Twill\Models\Media;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once __DIR__.'/submitted-blocks.php';

$locale = config('app.locale');
// Landscape, portrait and wide images, so a carousel would change height between slides if it followed them.
$sizes = [1 => [1200, 800], 2 => [800, 1200], 3 => [1200, 400]];
$images = static fn (string $prefix): array => array_map(static function (int $number) use ($prefix, $sizes): array {
    [$width, $height] = $sizes[$number];
    $media = Media::query()->forceCreate([
        'uuid' => "gallery/{$prefix}-{$number}.jpg",
        'filename' => "{$prefix}-{$number}.jpg",
        'width' => $width,
        'height' => $height,
        'alt_text' => "{$prefix} {$number}",
        'caption' => '',
    ]);

    return ['id' => $media->id, 'crops' => ['default' => [
        'name' => 'default', 'x' => 0, 'y' => 0, 'width' => $width, 'height' => $height,
    ]]];
}, array_keys($sizes));
$carousel = static fn (string $prefix): array => submittedBlock(
    'gallery',
    ['gallery_title' => [$locale => "{$prefix} gallery"], 'gallery_presentation' => 'carousel'],
    medias: ['gallery_images' => $images($prefix)],
);

$page = $app->make(PageRepository::class)->create([
    'published' => false,
    'title' => [$locale => 'Gallery browser page'],
    'languages' => publishedLanguages($locale),
    'blocks' => [
        $carousel('First'),
        $carousel('Second'),
        submittedBlock('accordion', blocks: ['accordion_items' => [
            submittedBlock('accordion_item', [
                'accordion_item_title' => [$locale => 'Question'],
                'accordion_item_content' => [$locale => '<p>Answer</p>'],
            ], repeater: true),
        ]]),
    ],
]);

echo json_encode(['pageId' => $page->id], JSON_THROW_ON_ERROR);

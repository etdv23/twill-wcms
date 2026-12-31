<?php

use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostTagRepository;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once __DIR__.'/submitted-blocks.php';

$locale = config('app.locale');
$language = ['languages' => publishedLanguages($locale)];
$posts = $app->make(PostRepository::class);
$categories = $app->make(PostCategoryRepository::class);
$tags = $app->make(PostTagRepository::class);

$source = $posts->create([
    'title' => [$locale => 'Browser source'],
    'content' => [$locale => '<p>Link target text</p>'],
] + $language);
$destination = $posts->create([
    'title' => [$locale => 'Browser destination'],
    'published' => true,
] + $language);
$categories->create(['title' => [$locale => 'Browser Alpha']] + $language);
$categories->create(['title' => [$locale => 'Browser Beta']] + $language);
$tags->create(['title' => [$locale => 'Browser Existing']] + $language);

echo json_encode(['source' => $source->id, 'destination' => $destination->id], JSON_THROW_ON_ERROR);

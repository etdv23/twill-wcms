<?php

use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$locale = config('app.locale');
$pages = $app->make(PageRepository::class);
$page = static fn (string $title, string $slug) => $pages->create([
    'title' => [$locale => $title],
    'slug' => [$locale => $slug],
    'published' => true,
    'languages' => [['value' => $locale, 'published' => true]],
]);

echo json_encode([
    'home' => $page('Browser Welcome', 'browser-welcome')->id,
    'notFound' => $page('Browser Lost', 'browser-lost')->id,
], JSON_THROW_ON_ERROR);

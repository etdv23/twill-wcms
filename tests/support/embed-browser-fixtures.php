<?php

use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once __DIR__.'/submitted-blocks.php';

$frame = submittedBlock('embed', [
    'embed_code' => [
        'en' => '<iframe src="https://player.example/en" title="English player" width="420"></iframe>',
        'vi' => '<iframe src="https://player.example/vi" title="Vietnamese player" width="420"></iframe>',
    ],
    'embed_alignment' => 'right',
    'embed_padding_top' => 'pt-4',
    'embed_anchor' => 'browser-embed',
    'embed_html_classes' => 'feature',
]);
$repository = $app->make(PageRepository::class);
$page = $repository->create([
    'title' => ['en' => 'Embed browser page', 'vi' => 'Embed tiếng Việt'],
    'blocks' => [$frame],
    'languages' => publishedLanguages('en', 'vi'),
]);

$source = $_SERVER['argv'][1] ?? throw new RuntimeException('The widget fixture needs an HTTPS script URL.');
config(['twill-wcms.embed.script_providers' => [$source => ['title' => 'Browser widget']]]);
$widget = $repository->create([
    'title' => ['en' => 'Widget browser page'],
    'languages' => publishedLanguages('en'),
    'blocks' => [submittedBlock('embed', ['embed_code' => ['en' => '<script src="'.$source.'"></script>']])],
]);

echo json_encode(['pageId' => $page->getKey(), 'widgetHtml' => $widget->renderBlocks()], JSON_THROW_ON_ERROR);

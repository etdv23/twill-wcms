<?php

use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once __DIR__.'/submitted-blocks.php';

$locale = config('app.locale');
$item = static fn (string $title, string $body): array => submittedBlock('accordion_item', [
    'accordion_item_title' => [$locale => $title],
    'accordion_item_content' => [$locale => "<p>{$body}</p>"],
], repeater: true);

$page = $app->make(PageRepository::class)->create([
    'published' => false,
    'title' => [$locale => 'Accordion browser page'],
    'languages' => publishedLanguages($locale),
    'blocks' => [submittedBlock('accordion', blocks: ['accordion_items' => [
        $item('First question', 'First answer'),
        $item('Second question', 'Second answer'),
    ]])],
]);

echo json_encode(['pageId' => $page->id], JSON_THROW_ON_ERROR);

<?php

use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$locale = config('app.locale');
$languages = ['languages' => [['value' => $locale, 'published' => true]]];
$menu = $app->make(MenuRepository::class)->create(['slug' => 'icons', 'title' => [$locale => 'Icons']] + $languages);
$item = $app->make(MenuItemRepository::class)->create([
    'menu_id' => $menu->id,
    'label' => [$locale => 'With icon'],
    'destination_type' => 'none',
] + $languages);

echo json_encode(['menuId' => $menu->id, 'itemId' => $item->id], JSON_THROW_ON_ERROR);

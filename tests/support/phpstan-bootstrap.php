<?php

/**
 * Boots the host application for Larastan, which cannot find it from the package root.
 */

use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/bootstrap.php';

$app = require $_ENV['APP_BASE_PATH'].'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! defined('LARAVEL_VERSION')) {
    define('LARAVEL_VERSION', $app->version());
}

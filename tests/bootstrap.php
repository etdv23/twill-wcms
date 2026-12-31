<?php

/**
 * Runs the suite with the package's own dev dependencies (Pest, PHPUnit, Laravel)
 * while booting the host application, whose App\ classes and host-only packages
 * are only known to the host's autoloader.
 */
$hostPath = dirname(__DIR__, 3);

$packageLoader = require dirname(__DIR__).'/vendor/autoload.php';

require $hostPath.'/vendor/autoload.php';

// Composer prepends each loader it registers, so restore the package loader to the front.
$packageLoader->unregister();
$packageLoader->register(true);

// Laravel would otherwise infer the package root from the first registered loader.
$_ENV['APP_BASE_PATH'] = $_SERVER['APP_BASE_PATH'] = $hostPath;

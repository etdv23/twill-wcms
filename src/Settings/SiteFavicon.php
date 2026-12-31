<?php

namespace Etdv\Wcms\Settings;

/**
 * Favicon URLs rendered as PNG from the square favicon crop.
 */
final readonly class SiteFavicon
{
    public const ICON_SIZE = 32;

    public const APPLE_TOUCH_ICON_SIZE = 180;

    public function __construct(
        public string $iconUrl,
        public string $appleTouchIconUrl,
    ) {}
}

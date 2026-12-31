<?php

namespace Etdv\Wcms\Settings;

final readonly class SiteImage
{
    public function __construct(
        public string $url,
        public string $alt = '',
        public ?int $width = null,
        public ?int $height = null,
    ) {}
}

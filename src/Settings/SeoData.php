<?php

namespace Etdv\Wcms\Settings;

final readonly class SeoData
{
    public const NOINDEX = 'noindex, nofollow';

    public function __construct(
        public string $title,
        public string $siteName,
        public ?string $description = null,
        public ?string $imageUrl = null,
        public ?string $canonicalUrl = null,
        public ?string $robots = null,
    ) {}
}

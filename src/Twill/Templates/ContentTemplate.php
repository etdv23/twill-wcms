<?php

namespace Etdv\Wcms\Twill\Templates;

final readonly class ContentTemplate
{
    public function __construct(
        public string $key,
        public string $label,
        public bool $contained,
        public bool $header,
        public bool $footer,
    ) {}
}

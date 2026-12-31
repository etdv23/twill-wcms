<?php

namespace Etdv\Wcms\Icons;

final readonly class IconDefinition
{
    /**
     * @param  array<int, string>  $searchTerms
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $label,
        public string $bladeIcon,
        public array $searchTerms = [],
    ) {}
}

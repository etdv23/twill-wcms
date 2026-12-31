<?php

namespace Etdv\Wcms\Icons;

interface IconCollection
{
    public function namespace(): string;

    public function label(): string;

    /**
     * @return array<int, IconDefinition>
     */
    public function icons(): array;

    public function find(string $name): ?IconDefinition;
}

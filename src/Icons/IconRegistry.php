<?php

namespace Etdv\Wcms\Icons;

use InvalidArgumentException;
use LogicException;

final class IconRegistry
{
    /**
     * @var array<string, IconCollection>
     */
    private array $collections = [];

    public function register(IconCollection $collection): void
    {
        $namespace = $collection->namespace();

        try {
            new IconKey($namespace, 'icon');
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException("Invalid icon collection namespace [$namespace].");
        }

        if (isset($this->collections[$namespace])) {
            throw new LogicException("Icon collection namespace [$namespace] is already registered.");
        }

        $this->collections[$namespace] = $collection;
    }

    /**
     * @return array<int, IconCollection>
     */
    public function collections(): array
    {
        return array_values($this->collections);
    }

    public function collection(string $namespace): ?IconCollection
    {
        return $this->collections[$namespace] ?? null;
    }

    public function find(?string $key): ?IconDefinition
    {
        $parsed = IconKey::tryParse($key);

        if ($parsed === null) {
            return null;
        }

        return $this->collection($parsed->collection)?->find($parsed->icon);
    }

    public function contains(?string $key): bool
    {
        return $this->find($key) !== null;
    }
}

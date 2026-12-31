<?php

namespace Etdv\Wcms\Icons;

use InvalidArgumentException;
use Stringable;

final readonly class IconKey implements Stringable
{
    private const PART_PATTERN = '/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/';

    public function __construct(
        public string $collection,
        public string $icon,
    ) {
        if (! self::isValidPart($collection) || ! self::isValidPart($icon)) {
            throw new InvalidArgumentException("Invalid icon key [$collection:$icon].");
        }
    }

    public static function parse(string $key): self
    {
        if (substr_count($key, ':') !== 1) {
            throw new InvalidArgumentException("Invalid icon key [$key].");
        }

        [$collection, $icon] = explode(':', $key, 2);

        return new self($collection, $icon);
    }

    public static function tryParse(?string $key): ?self
    {
        if ($key === null || $key === '') {
            return null;
        }

        try {
            return self::parse($key);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function __toString(): string
    {
        return $this->collection.':'.$this->icon;
    }

    private static function isValidPart(string $part): bool
    {
        return preg_match(self::PART_PATTERN, $part) === 1;
    }
}

<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Resolution;

use InvalidArgumentException;

final readonly class ResolvedMenu
{
    /**
     * @var list<ResolvedMenuItem>
     */
    public array $items;

    /**
     * @param  array<int, ResolvedMenuItem>  $items
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $locale,
        array $items = [],
    ) {
        foreach ($items as $item) {
            if (! $item instanceof ResolvedMenuItem) {
                throw new InvalidArgumentException('Menu items must be resolved menu items.');
            }
        }

        $this->items = array_values($items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}

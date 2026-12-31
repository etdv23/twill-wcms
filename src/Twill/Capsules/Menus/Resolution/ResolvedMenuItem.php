<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Resolution;

use InvalidArgumentException;

/**
 * A null URL can mean an unavailable destination or an intentional grouping item.
 */
final readonly class ResolvedMenuItem
{
    /**
     * @var list<ResolvedMenuItem>
     */
    public array $children;

    /**
     * @param  array<int, ResolvedMenuItem>  $children
     */
    public function __construct(
        public string $label,
        public ?string $url = null,
        public ?string $target = null,
        public ?string $rel = null,
        public ?string $iconKey = null,
        array $children = [],
    ) {
        foreach ($children as $child) {
            if (! $child instanceof self) {
                throw new InvalidArgumentException('Menu item children must be resolved menu items.');
            }
        }

        $this->children = array_values($children);
    }

    public function isLink(): bool
    {
        return $this->url !== null;
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }
}

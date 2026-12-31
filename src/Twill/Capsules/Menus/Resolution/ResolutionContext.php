<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Resolution;

use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;

/**
 * @internal
 */
final readonly class ResolutionContext
{
    public function __construct(
        public Menu $menu,
        public string $locale,
        public string $fallbackLocale,
    ) {}

    /**
     * Reads a translated value from loaded translations, falling back per value to the fallback locale.
     */
    public function translated(Menu|MenuItem $model, string $attribute): ?string
    {
        foreach (array_unique([$this->locale, $this->fallbackLocale]) as $locale) {
            $value = $model->translations->firstWhere('locale', $locale)?->{$attribute};

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }
}

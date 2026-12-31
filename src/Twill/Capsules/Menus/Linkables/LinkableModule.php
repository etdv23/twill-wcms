<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Linkables;

use Illuminate\Database\Eloquent\Model;

interface LinkableModule
{
    /**
     * @return class-string<Model>
     */
    public function modelClass(): string;

    public function label(): string;

    public function moduleName(): string;

    /**
     * Relations loaded with targets during menu resolution so availability and URL checks do not lazy load.
     *
     * @return array<int, string>
     */
    public function eagerLoads(): array;

    public function isAvailable(Model $model, string $locale): bool;

    /**
     * The target's localized URL, or null if it has none. Menu resolution only calls this for
     * targets that isAvailable() accepted, so implementations need not repeat that check.
     */
    public function url(Model $model, string $locale): ?string;
}

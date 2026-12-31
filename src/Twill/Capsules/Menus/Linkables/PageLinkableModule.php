<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Linkables;

use Carbon\CarbonInterface;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

final class PageLinkableModule implements LinkableModule
{
    public function modelClass(): string
    {
        return Page::class;
    }

    public function label(): string
    {
        return 'Pages';
    }

    public function moduleName(): string
    {
        return 'pages';
    }

    public function eagerLoads(): array
    {
        return ['translations', 'slugs', 'ancestors.slugs'];
    }

    public function isAvailable(Model $model, string $locale): bool
    {
        if (! $model instanceof Page
            || $model->trashed()
            || ! (bool) $model->published
            || ! (bool) $model->public
            || ! $this->dateIsAvailable($model->publish_start_date, before: true)
            || ! $this->dateIsAvailable($model->publish_end_date, before: false)) {
            return false;
        }

        $translation = $model->translate($locale, false);

        return $translation !== null && (bool) $translation->active;
    }

    public function url(Model $model, string $locale): ?string
    {
        return $model instanceof Page ? $model->permalinkPath($locale) : null;
    }

    private function dateIsAvailable(mixed $date, bool $before): bool
    {
        if ($date === null || $date === '') {
            return true;
        }

        if (! $date instanceof CarbonInterface) {
            $date = Carbon::parse($date);
        }

        return $before ? $date->isPast() : $date->isFuture();
    }
}

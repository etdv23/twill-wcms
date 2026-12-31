<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Batch target reads by linkable type rather than querying per button.
 */
final class ButtonLinks
{
    /**
     * @param  array<array-key, Block>  $buttons
     * @return array<array-key, ?string>
     */
    public static function urls(array $buttons, string $locale): array
    {
        $registry = app(LinkableModuleRegistry::class);
        $targets = self::targets($buttons);

        foreach (collect($targets)->groupBy(fn (Model $target): string => $target::class, preserveKeys: true) as $class => $models) {
            try {
                (new Collection($models->all()))->loadMissing($registry->forModel($class)?->eagerLoads() ?? []);
            } catch (Throwable $exception) {
                report($exception);
                $targets = array_diff_key($targets, $models->all());
            }
        }

        return array_map(static function (Model $target) use ($registry, $locale): ?string {
            try {
                return $registry->availableUrl($target, $locale);
            } catch (Throwable $exception) {
                report($exception);

                return null;
            }
        }, $targets);
    }

    /**
     * @param  array<array-key, Block>  $buttons
     * @return array<array-key, Model>
     */
    public static function targets(array $buttons): array
    {
        if ($buttons === []) {
            return [];
        }

        $registry = app(LinkableModuleRegistry::class);
        (new Collection($buttons))->loadMissing('relatedItems');

        // Only registered types are kept, because loading a type whose class is gone fails.
        $selected = new Collection;
        foreach ($buttons as $button) {
            $items = $button->relatedItems->filter(
                static fn (Model $item): bool => $item->getAttribute('browser_name') === ButtonGroup::LINKABLES_FIELD
                    && $registry->findByEndpointType($item->getAttribute('related_type')) !== null,
            );
            $button->setRelation('relatedItems', $items);
            $selected->push(...$items);
        }
        $selected->loadMissing('related');

        // The block editor's preview holds unsaved selections only in the cache that getFirstRelated() reads.
        return array_filter(array_map(static function (Block $button): ?Model {
            $target = $button->getFirstRelated(ButtonGroup::LINKABLES_FIELD);

            return $target instanceof Model ? $target : null;
        }, $buttons));
    }
}

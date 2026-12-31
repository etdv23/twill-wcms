<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Resolution;

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Services\MenuTreeManager;
use Etdv\Wcms\Twill\Capsules\Menus\Support\MenuUrlPolicy;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Memoized results belong to the current request; workers must resolve afresh on the next request.
 */
final class MenuResolver
{
    /**
     * @var array<string, ResolvedMenu|null>
     */
    private array $resolved = [];

    public function __construct(
        private readonly MenuRepository $menus,
        private readonly LinkableModuleRegistry $linkables,
        private readonly MenuUrlPolicy $urlPolicy,
        private readonly LoggerInterface $logger,
    ) {}

    public function resolve(string $slug, ?string $locale = null): ?ResolvedMenu
    {
        $slug = strtolower(trim($slug));
        $locale ??= app()->getLocale();
        $key = "$slug|$locale";

        if (! array_key_exists($key, $this->resolved)) {
            $this->resolved[$key] = $this->build($slug, $locale);
        }

        return $this->resolved[$key];
    }

    private function build(string $slug, string $locale): ?ResolvedMenu
    {
        if ($slug === '') {
            return null;
        }

        $menu = $this->menus->findPublishedAggregate($slug);

        if ($menu === null) {
            return null;
        }

        $fallbackLocale = (string) config('app.fallback_locale');
        $context = new ResolutionContext($menu, $locale, $fallbackLocale);
        $childrenByParent = $menu->menuItems->groupBy(static fn (MenuItem $item): string => (string) $item->parent_id);
        $this->reportOrphans($menu, $childrenByParent);

        return new ResolvedMenu(
            slug: $menu->slug,
            title: (string) $context->translated($menu, 'title'),
            locale: $locale,
            items: $this->buildLevel($context, $childrenByParent, '', 1),
        );
    }

    /**
     * @param  Collection<array-key, EloquentCollection<int, MenuItem>>  $childrenByParent
     * @return list<ResolvedMenuItem>
     */
    private function buildLevel(ResolutionContext $context, Collection $childrenByParent, string $parentId, int $depth): array
    {
        $items = $childrenByParent->get($parentId, collect());

        if ($items->isEmpty()) {
            return [];
        }

        if ($depth > MenuTreeManager::MAX_DEPTH) {
            $this->logger->warning('Menu items below the maximum depth were excluded from the resolved menu.', [
                'menu' => $context->menu->slug,
                'parent_item_id' => (int) $parentId,
                'excluded_item_ids' => $items->pluck('id')->all(),
                'max_depth' => MenuTreeManager::MAX_DEPTH,
            ]);

            return [];
        }

        return $items
            ->map(fn (MenuItem $item): ResolvedMenuItem => $this->buildItem(
                $context,
                $item,
                $this->buildLevel($context, $childrenByParent, (string) $item->getKey(), $depth + 1),
            ))
            ->values()
            ->all();
    }

    /**
     * @param  list<ResolvedMenuItem>  $children
     */
    private function buildItem(ResolutionContext $context, MenuItem $item, array $children): ResolvedMenuItem
    {
        $url = $this->resolveUrl($context, $item);
        $opensInNewTab = $url !== null && $item->open_in_new_tab;

        return new ResolvedMenuItem(
            label: (string) $context->translated($item, 'label'),
            url: $url,
            target: $opensInNewTab ? '_blank' : null,
            rel: $opensInNewTab ? 'noopener noreferrer' : null,
            iconKey: $item->icon_key ?: null,
            children: $children,
        );
    }

    private function resolveUrl(ResolutionContext $context, MenuItem $item): ?string
    {
        return match ($item->destination_type) {
            DestinationType::Url => $this->resolveCustomUrl($context, $item),
            DestinationType::Entity => $this->resolveEntityUrl($context, $item),
            default => null,
        };
    }

    private function resolveCustomUrl(ResolutionContext $context, MenuItem $item): ?string
    {
        $url = $context->translated($item, 'url');

        try {
            return $this->urlPolicy->normalize($url);
        } catch (InvalidArgumentException) {
            $this->reportUnavailable($context, $item, 'The stored custom URL is missing or not allowed.', [
                'url' => $url,
            ]);

            return null;
        }
    }

    private function resolveEntityUrl(ResolutionContext $context, MenuItem $item): ?string
    {
        $module = $this->linkables->findByEndpointType($item->linkable_type);
        $target = $item->getRelationValue('linkable');
        $details = ['linkable_type' => $item->linkable_type, 'linkable_id' => $item->linkable_id];

        if ($module === null) {
            $this->reportUnavailable($context, $item, 'The linked content type is not registered.', $details);

            return null;
        }

        if (! $target instanceof Model) {
            $this->reportUnavailable($context, $item, 'The linked content is missing or deleted.', $details);

            return null;
        }

        try {
            $url = $this->linkables->availableUrl($target, $context->locale);
        } catch (Throwable $exception) {
            $this->reportUnavailable($context, $item, 'The linked content could not produce a URL.', $details + [
                'exception' => $exception,
            ]);

            return null;
        }

        $url = trim((string) $url);

        if ($url === '' || $url === '#' || ! $this->urlPolicy->accepts($url)) {
            $this->reportUnavailable($context, $item, 'The linked content is unavailable or has no usable URL.', $details + [
                'url' => $url,
            ]);

            return null;
        }

        return $url;
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function reportUnavailable(ResolutionContext $context, MenuItem $item, string $reason, array $details = []): void
    {
        $this->logger->warning("Menu item destination is unavailable: $reason", $details + [
            'menu' => $context->menu->slug,
            'menu_item_id' => $item->getKey(),
            'destination_type' => $item->destination_type->value,
            'locale' => $context->locale,
        ]);
    }

    /**
     * @param  Collection<array-key, EloquentCollection<int, MenuItem>>  $childrenByParent
     */
    private function reportOrphans(Menu $menu, Collection $childrenByParent): void
    {
        $loadedIds = $menu->menuItems->map(static fn (MenuItem $item): string => (string) $item->getKey())->all();
        $orphanIds = $childrenByParent
            ->reject(static fn (Collection $items, string $parentId): bool => $parentId === '' || in_array($parentId, $loadedIds, true))
            ->flatten()
            ->pluck('id')
            ->all();

        if ($orphanIds !== []) {
            $this->logger->warning('Menu items with a missing parent were excluded from the resolved menu.', [
                'menu' => $menu->slug,
                'excluded_item_ids' => $orphanIds,
            ]);
        }
    }
}

<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Repositories;

use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends ModuleRepository<Menu>
 */
class MenuRepository extends ModuleRepository
{
    use HandleTranslations;

    public function __construct(
        Menu $model,
        private readonly LinkableModuleRegistry $linkables,
    ) {
        $this->model = $model;
    }

    /**
     * Loads a published, non-deleted Menu with everything resolution reads: translations, its ordered
     * item tree with translations, and each entity item's registered target with the adapter's relations.
     */
    public function findPublishedAggregate(string $slug): ?Menu
    {
        /** @var Menu|null $menu */
        $menu = $this->model->newQuery()
            ->published()
            ->where('slug', $slug)
            ->with([
                'translations',
                'menuItems' => static fn ($query) => $query
                    ->orderBy('position')
                    ->orderBy('_lft')
                    ->orderBy('id'),
                'menuItems.translations',
            ])
            ->first();

        if ($menu !== null) {
            $this->loadLinkables($menu->menuItems);
        }

        return $menu;
    }

    /**
     * Targets are loaded per registered type instead of through MorphTo eager loading, which would fail
     * on a stored type whose class no longer exists. Unregistered or missing targets become null.
     *
     * @param  Collection<int, MenuItem>  $items
     */
    private function loadLinkables(Collection $items): void
    {
        $entityItems = $items->filter(
            static fn (MenuItem $item): bool => $item->destination_type === DestinationType::Entity,
        );

        $items->diff($entityItems)->each(static fn (MenuItem $item) => $item->setRelation('linkable', null));

        foreach ($entityItems->groupBy('linkable_type') as $type => $typedItems) {
            $module = $this->linkables->findByEndpointType((string) $type);
            $targets = $module === null
                ? collect()
                : $module->modelClass()::query()
                    ->with($module->eagerLoads())
                    ->whereKey($typedItems->pluck('linkable_id')->filter()->unique()->all())
                    ->get()
                    ->keyBy(static fn ($target) => $target->getKey());

            foreach ($typedItems as $item) {
                $item->setRelation('linkable', $targets->get($item->linkable_id));
            }
        }
    }
}

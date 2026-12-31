<?php

namespace Etdv\Wcms\Icons;

use BladeUI\Icons\Factory;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\Cache;

final class IconCatalog
{
    public function __construct(
        private readonly IconRegistry $icons,
        private readonly Factory $bladeIcons,
    ) {}

    /**
     * Built once per set of registered collections and installed packages, since rendering every preview is slow.
     *
     * @return array<int, array{collection: string, collectionLabel: string, key: string, name: string, label: string, searchTerms: array<int, string>, preview: string}>
     */
    public function all(): array
    {
        return Cache::rememberForever($this->cacheKey(), fn (): array => $this->build());
    }

    /**
     * Changes when a collection is registered or removed, or when any Composer package (such as an icon set) changes.
     */
    public function cacheKey(): string
    {
        $collections = array_map(
            static fn (IconCollection $collection): string => $collection->namespace().'='.$collection::class,
            $this->icons->collections(),
        );

        return 'twill-wcms.icon-catalog.'.hash('xxh128', serialize([$collections, InstalledVersions::getAllRawData()]));
    }

    /**
     * @return array<int, array{collection: string, collectionLabel: string, key: string, name: string, label: string, searchTerms: array<int, string>, preview: string}>
     */
    private function build(): array
    {
        $catalog = [];

        foreach ($this->icons->collections() as $collection) {
            foreach ($collection->icons() as $icon) {
                $catalog[] = $this->entry($collection, $icon);
            }
        }

        return $catalog;
    }

    /**
     * @return array{collection: string, collectionLabel: string, key: string, name: string, label: string, searchTerms: array<int, string>, preview: string}|null
     */
    public function find(?string $key): ?array
    {
        $parsedKey = IconKey::tryParse($key);
        $collection = $parsedKey ? $this->icons->collection($parsedKey->collection) : null;
        $icon = $collection?->find($parsedKey->icon);

        return $icon ? $this->entry($collection, $icon) : null;
    }

    /**
     * @return array{collection: string, collectionLabel: string, key: string, name: string, label: string, searchTerms: array<int, string>, preview: string}
     */
    private function entry(IconCollection $collection, IconDefinition $icon): array
    {
        return [
            'collection' => $collection->namespace(),
            'collectionLabel' => $collection->label(),
            'key' => $icon->key,
            'name' => $icon->name,
            'label' => $icon->label,
            'searchTerms' => $icon->searchTerms,
            'preview' => $this->bladeIcons->svg($icon->bladeIcon, '', [
                'aria-hidden' => 'true',
                'focusable' => 'false',
            ])->toHtml(),
        ];
    }
}

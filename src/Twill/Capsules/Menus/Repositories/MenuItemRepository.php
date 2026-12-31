<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleNesting;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use Etdv\Wcms\Icons\IconRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Services\MenuTreeManager;
use Etdv\Wcms\Twill\Capsules\Menus\Support\MenuUrlPolicy;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * @extends ModuleRepository<MenuItem>
 */
class MenuItemRepository extends ModuleRepository
{
    use HandleNesting;
    use HandleTranslations;

    public function __construct(
        MenuItem $model,
        private readonly MenuTreeManager $treeManager,
        private readonly LinkableModuleRegistry $linkables,
        private readonly MenuUrlPolicy $urlPolicy,
        private readonly IconRegistry $icons,
    ) {
        $this->model = $model;
    }

    public function prepareFieldsBeforeCreate(array $fields): array
    {
        if (! isset($fields['menu_id']) || ! is_numeric($fields['menu_id'])) {
            throw ValidationException::withMessages([
                'menu_id' => 'A Menu item must be created within a Menu.',
            ]);
        }

        // The model is filled before prepareFieldsBeforeSave() runs, and Nestedset resolves parent_id
        // within the menu_id scope as soon as it is set, so ownership must come first and the parent
        // must be validated before filling.
        $fields = ['menu_id' => (int) $fields['menu_id']] + $fields;

        if (array_key_exists('parent_id', $fields)) {
            $fields['parent_id'] = $this->normalizedParentId($fields['parent_id']);
            $this->treeManager->assertParentAllowed(new MenuItem(['menu_id' => $fields['menu_id']]), $fields['parent_id']);
        }

        return parent::prepareFieldsBeforeCreate($fields);
    }

    private function normalizedParentId(mixed $parentId): ?int
    {
        // Twill's form store submits 0 for a root item.
        return is_numeric($parentId) && (int) $parentId > 0 ? (int) $parentId : null;
    }

    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        if ($object->exists) {
            unset($fields['menu_id']);
        }

        $fields = parent::prepareFieldsBeforeSave($object, $fields);

        if (array_key_exists('parent_id', $fields)) {
            $fields['parent_id'] = $this->normalizedParentId($fields['parent_id']);
        }

        // New items were checked in prepareFieldsBeforeCreate(), before Nestedset could resolve the parent.
        if ($object->exists) {
            $this->treeManager->assertParentAllowed($object, $fields['parent_id'] ?? null);
        }

        if (array_key_exists('icon_key', $fields)) {
            $fields['icon_key'] = $this->validatedIconKey($fields['icon_key']);
        }

        return $this->prepareDestination($object, $fields);
    }

    private function validatedIconKey(mixed $iconKey): ?string
    {
        if ($iconKey === null || $iconKey === '') {
            return null;
        }

        if (! is_string($iconKey) || ! $this->icons->contains($iconKey)) {
            throw ValidationException::withMessages([
                'icon_key' => 'The icon must be a registered icon key.',
            ]);
        }

        return $iconKey;
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);
        unset($fields['browsers']['linkables']);

        // A new item has no translations, so Twill would seed translated inputs with null instead of a locale map.
        foreach ($object->getTranslatedAttributes() as $attribute) {
            $fields['translations'][$attribute] ??= [];
        }

        if (! $object instanceof MenuItem || $object->destination_type !== DestinationType::Entity) {
            return $fields;
        }

        // Resolve through the registry rather than MorphTo, which fails on a type whose class no longer exists.
        $module = $this->linkables->findByEndpointType($object->linkable_type);
        $linkable = $module?->modelClass()::query()->find($object->linkable_id);

        if ($module === null || $linkable === null) {
            return $fields;
        }

        try {
            $edit = moduleRoute($module->moduleName(), '', 'edit', $linkable->getKey());
        } catch (Throwable) {
            $edit = null;
        }

        $fields['browsers']['linkables'] = [array_filter([
            'id' => $linkable->getKey(),
            'name' => $linkable->titleInBrowser ?? $linkable->title ?? (string) $linkable->getKey(),
            'edit' => $edit,
            'endpointType' => $linkable->getMorphClass(),
        ], static fn (mixed $value): bool => $value !== null)];

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function prepareDestination(MenuItem $object, array $fields): array
    {
        $destination = $this->destinationType($fields['destination_type'] ?? $object->destination_type);
        $fields['destination_type'] = $destination->value;

        [$linkableId, $linkableType] = $this->submittedLinkable($object, $fields);
        unset($fields['browsers']);

        if ($destination === DestinationType::Entity) {
            $this->assertRegisteredLinkable($linkableId, $linkableType);
            $fields['linkable_id'] = (int) $linkableId;
            $fields['linkable_type'] = $linkableType;
        } else {
            $fields['linkable_id'] = null;
            $fields['linkable_type'] = null;
        }

        $fallbackLocale = (string) config('app.fallback_locale');
        $hasFallbackUrl = false;

        foreach (getLocales() as $locale) {
            if (! isset($fields[$locale]) || ! is_array($fields[$locale])) {
                continue;
            }

            if ($destination !== DestinationType::Url) {
                $fields[$locale]['url'] = null;

                continue;
            }

            $url = $fields[$locale]['url'] ?? null;

            if ($url === null || trim((string) $url) === '') {
                $fields[$locale]['url'] = null;

                continue;
            }

            try {
                $fields[$locale]['url'] = $this->urlPolicy->normalize((string) $url);
            } catch (InvalidArgumentException) {
                throw ValidationException::withMessages([
                    "url.$locale" => 'The custom URL must be a safe relative, HTTP(S), mail, telephone, or fragment URL.',
                ]);
            }

            $hasFallbackUrl = $hasFallbackUrl || $locale === $fallbackLocale;
        }

        if ($destination === DestinationType::Url && ! $hasFallbackUrl) {
            throw ValidationException::withMessages([
                "url.$fallbackLocale" => 'A custom URL is required in the fallback locale.',
            ]);
        }

        $fields['open_in_new_tab'] = $destination !== DestinationType::None
            && filter_var($fields['open_in_new_tab'] ?? $object->open_in_new_tab ?? false, FILTER_VALIDATE_BOOLEAN);

        return $fields;
    }

    private function destinationType(mixed $value): DestinationType
    {
        if ($value instanceof DestinationType) {
            return $value;
        }

        $destination = is_string($value) ? DestinationType::tryFrom($value) : null;

        if ($destination === null) {
            throw ValidationException::withMessages([
                'destination_type' => 'The destination must be none, url, or entity.',
            ]);
        }

        return $destination;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{0: mixed, 1: mixed}
     */
    private function submittedLinkable(MenuItem $object, array $fields): array
    {
        if (array_key_exists('browsers', $fields)) {
            return [
                Arr::get($fields, 'browsers.linkables.0.id'),
                Arr::get($fields, 'browsers.linkables.0.endpointType'),
            ];
        }

        if (array_key_exists('linkable_id', $fields) || array_key_exists('linkable_type', $fields)) {
            return [$fields['linkable_id'] ?? null, $fields['linkable_type'] ?? null];
        }

        return [$object->linkable_id ?? null, $object->linkable_type ?? null];
    }

    private function assertRegisteredLinkable(mixed $id, mixed $type): void
    {
        $module = is_string($type) ? $this->linkables->findByEndpointType($type) : null;

        if ($module === null || ! is_numeric($id)) {
            throw ValidationException::withMessages([
                'browsers.linkables' => 'Select exactly one entity from a registered linkable module.',
            ]);
        }

        $modelClass = $module->modelClass();

        if (! $modelClass::query()->whereKey((int) $id)->exists()) {
            throw ValidationException::withMessages([
                'browsers.linkables' => 'The selected entity does not exist.',
            ]);
        }
    }
}

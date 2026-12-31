<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Linkables;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;

final class LinkableModuleRegistry
{
    /**
     * @var array<class-string<Model>, LinkableModule>
     */
    private array $modules = [];

    public function register(LinkableModule $module): void
    {
        $modelClass = $module->modelClass();

        if (! is_subclass_of($modelClass, Model::class)
            || trim($module->label()) === ''
            || trim($module->moduleName()) === '') {
            throw new InvalidArgumentException('A linkable module must describe a valid Eloquent model, label, and Twill module.');
        }

        if (isset($this->modules[$modelClass])) {
            throw new LogicException("Linkable model [$modelClass] is already registered.");
        }

        $endpointType = (new $modelClass)->getMorphClass();

        if ($this->findByEndpointType($endpointType) !== null) {
            throw new LogicException("Linkable morph type [$endpointType] is already registered.");
        }

        $this->modules[$modelClass] = $module;
    }

    /**
     * @return array<int, LinkableModule>
     */
    public function modules(): array
    {
        return array_values($this->modules);
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public function browserEndpoints(): array
    {
        return array_map(static fn (LinkableModule $module): array => [
            'label' => $module->label(),
            'value' => moduleRoute(moduleName: $module->moduleName(), action: 'browser', absolute: false),
        ], $this->modules());
    }

    public function forModel(Model|string $model): ?LinkableModule
    {
        $modelClass = is_string($model) ? $model : $model::class;

        return $this->modules[$modelClass] ?? null;
    }

    public function findByEndpointType(?string $endpointType): ?LinkableModule
    {
        if ($endpointType === null || $endpointType === '') {
            return null;
        }

        foreach ($this->modules as $modelClass => $module) {
            if ((new $modelClass)->getMorphClass() === $endpointType) {
                return $module;
            }
        }

        return null;
    }

    public function availableUrl(Model $target, string $locale): ?string
    {
        $module = $this->findByEndpointType($target->getMorphClass());

        return $module?->isAvailable($target, $locale) ? $module->url($target, $locale) : null;
    }
}

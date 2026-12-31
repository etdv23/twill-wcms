<?php

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Illuminate\Database\Eloquent\Model;

/**
 * A linkable module whose items are always available. A Closure as URL is called for each item.
 *
 * @param  class-string<Model>  $modelClass
 * @param  list<string>  $eagerLoads
 */
function linkableModuleStub(string $modelClass, string $moduleName, string $label = 'Stub', array $eagerLoads = [], string|Closure $url = '/stub'): LinkableModule
{
    return new class($modelClass, $moduleName, $label, $eagerLoads, $url) implements LinkableModule
    {
        /**
         * @param  class-string<Model>  $modelClass
         * @param  list<string>  $eagerLoads
         */
        public function __construct(
            private string $modelClass,
            private string $moduleName,
            private string $label,
            private array $eagerLoads,
            private string|Closure $url,
        ) {}

        public function modelClass(): string
        {
            return $this->modelClass;
        }

        public function label(): string
        {
            return $this->label;
        }

        public function moduleName(): string
        {
            return $this->moduleName;
        }

        public function eagerLoads(): array
        {
            return $this->eagerLoads;
        }

        public function isAvailable(Model $model, string $locale): bool
        {
            return true;
        }

        public function url(Model $model, string $locale): ?string
        {
            return $this->url instanceof Closure ? ($this->url)($model, $locale) : $this->url;
        }
    };
}

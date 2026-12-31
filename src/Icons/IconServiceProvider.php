<?php

namespace Etdv\Wcms\Icons;

use Etdv\Wcms\View\Components\Icon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Override;

final class IconServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(IconRegistry::class, static function (): IconRegistry {
            $registry = new IconRegistry;
            $registry->register(new LucideIconCollection);

            return $registry;
        });
    }

    public function boot(): void
    {
        Blade::component('wcms-icon', Icon::class);
    }
}

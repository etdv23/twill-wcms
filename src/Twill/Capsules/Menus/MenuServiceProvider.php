<?php

namespace Etdv\Wcms\Twill\Capsules\Menus;

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\PageLinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver;
use Etdv\Wcms\Twill\Capsules\Menus\Support\MenuUrlPolicy;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Registers Menu services. This is deliberately not named `MenusCapsuleServiceProvider`: Twill
 * registers that convention only while booting, too late for host providers that inject the
 * linkable registry from their own `boot()` methods.
 */
final class MenuServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(LinkableModuleRegistry::class, static function (): LinkableModuleRegistry {
            $registry = new LinkableModuleRegistry;
            $registry->register(new PageLinkableModule);

            return $registry;
        });

        $this->app->singleton(MenuUrlPolicy::class);

        // Scoped so memoized menus are discarded after each request, including in long-running workers.
        $this->app->scoped(MenuResolver::class);
    }
}

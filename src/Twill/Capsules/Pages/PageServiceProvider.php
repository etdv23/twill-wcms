<?php

namespace Etdv\Wcms\Twill\Capsules\Pages;

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Metadata\MetadataField;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Registers Page services. Not named `PagesCapsuleServiceProvider`: Twill registers that convention only while
 * booting, too late for host providers that use the metadata registry from their own `boot()` methods.
 */
final class PageServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $declareMetadata = static function (MetadataRegistry $registry): void {
            $registry->registerConfigModule(Page::class, 'pages');
            $registry->register(
                Page::class,
                MetadataField::translated('_seo_title'),
                MetadataField::translated('_seo_description'),
            );
        };
        $this->app->afterResolving(MetadataRegistry::class, $declareMetadata);

        if ($this->app->resolved(MetadataRegistry::class)) {
            $declareMetadata($this->app->make(MetadataRegistry::class));
        }
    }
}

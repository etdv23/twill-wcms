<?php

namespace Etdv\Wcms\Twill\Capsules\Posts;

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Posts\Console\SanitizePostContent;
use Etdv\Wcms\Twill\Capsules\Posts\Linkables\PostLinkableModule;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Metadata\MetadataField;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Illuminate\Support\ServiceProvider;

final class PostServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $registerPost = static function (LinkableModuleRegistry $registry): void {
            $registry->register(new PostLinkableModule);
        };
        $this->app->afterResolving(LinkableModuleRegistry::class, $registerPost);

        if ($this->app->resolved(LinkableModuleRegistry::class)) {
            $registerPost($this->app->make(LinkableModuleRegistry::class));
        }

        $declareMetadata = static function (MetadataRegistry $registry): void {
            $registry->registerConfigModule(Post::class, 'posts');
            $registry->register(
                Post::class,
                MetadataField::translated('_seo_title'),
                MetadataField::translated('_seo_description'),
            );
        };
        $this->app->afterResolving(MetadataRegistry::class, $declareMetadata);

        if ($this->app->resolved(MetadataRegistry::class)) {
            $declareMetadata($this->app->make(MetadataRegistry::class));
        }
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SanitizePostContent::class]);
        }
    }
}

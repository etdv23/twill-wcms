<?php

namespace Etdv\Wcms;

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Facades\TwillCapsules;
use A17\Twill\Facades\TwillNavigation;
use A17\Twill\Facades\TwillRoutes;
use A17\Twill\Http\Controllers\Admin\BlocksController as TwillBlocksController;
use A17\Twill\TwillPackageServiceProvider;
use A17\Twill\View\Components\Navigation\NavigationLink;
use Etdv\Wcms\Icons\IconServiceProvider;
use Etdv\Wcms\Settings\SettingsServiceProvider;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Etdv\Wcms\Twill\Capsules\Menus\MenuServiceProvider;
use Etdv\Wcms\Twill\Capsules\Pages\PageServiceProvider;
use Etdv\Wcms\Twill\Capsules\Posts\PostServiceProvider;
use Etdv\Wcms\Twill\Capsules\Posts\PostTaxonomyModule;
use Etdv\Wcms\Twill\Components\Fields\ImageWysiwyg;
use Etdv\Wcms\Twill\Components\Support\RichTextSanitizer;
use Etdv\Wcms\Twill\Http\Controllers\BlocksController;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Override;

class ServiceProvider extends TwillPackageServiceProvider
{
    /**
     * Where `dist/` is published under the host's `public/`. Built assets carry
     * this as their base URL, so both sides must change together.
     */
    private const ASSET_PATH = 'vendor/etdv/twill-wcms';

    public const VIEW_NAMESPACE = 'twill-wcms';

    /**
     * @var list<class-string<\Illuminate\Support\ServiceProvider>>
     */
    private const FEATURE_PROVIDERS = [
        IconServiceProvider::class,
        MenuServiceProvider::class,
        PageServiceProvider::class,
        PostServiceProvider::class,
        SettingsServiceProvider::class,
    ];

    /**
     * Capsules register, and appear in the admin navigation, in this order; unlisted capsules follow alphabetically.
     *
     * @var list<string>
     */
    private const CAPSULE_ORDER = [
        'Pages',
        'Posts',
        'Menus',
    ];

    #[Override]
    public function register(): void
    {
        $this->registerConfig();
        $this->app->singleton(MetadataRegistry::class);
        $this->app->singleton(RichTextSanitizer::class);
        $this->app->bind(TwillBlocksController::class, BlocksController::class);

        foreach (self::FEATURE_PROVIDERS as $provider) {
            $this->app->register($provider);
        }
    }

    private function registerConfig(): void
    {
        if ($this->app->configurationIsCached()) {
            return;
        }

        $defaults = require $this->packagePath('config', 'twill-wcms.php');
        $host = config('twill-wcms', []);
        $settings = array_replace($defaults, $host);

        foreach (['pages', 'posts'] as $module) {
            $settings[$module] = array_replace($defaults[$module], $host[$module] ?? []);
            $settings[$module]['templates'] = self::mergeTemplates(
                $defaults[$module]['templates'],
                $host[$module]['templates'] ?? [],
            );
        }

        $hostCrops = $host['default_crops'] ?? [];
        $settings['default_crops'] = array_replace($defaults['default_crops'], $hostCrops);
        foreach ($defaults['default_crops'] as $role => $crops) {
            $settings['default_crops'][$role] = array_replace($crops, $hostCrops[$role] ?? []);
        }

        config(['twill-wcms' => $settings]);
    }

    /**
     * Merges a host template list over a module's package list key by key: a host entry
     * overrides only the fields it supplies, new keys are appended, and `false` removes a key.
     *
     * @param  array<string, array<string, mixed>>  $defaults
     * @param  array<array-key, mixed>  $host
     * @return array<array-key, mixed>
     */
    private static function mergeTemplates(array $defaults, array $host): array
    {
        $templates = $defaults;

        foreach ($host as $key => $definition) {
            if ($definition === false) {
                unset($templates[$key]);

                continue;
            }

            $templates[$key] = is_array($definition)
                ? array_replace($defaults[$key] ?? [], $definition)
                : $definition;
        }

        return $templates;
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->registerViews();
        $this->registerAdminRoutes();
        $this->registerBlocks();
        $this->registerBladeComponents();
        $this->registerVueComponentsDirectory($this->packagePath('resources', 'assets', 'js', 'components'));
        $this->registerPublishes();
        $this->registerMetadata();
    }

    /**
     * Capsule providers declare their own metadata; configured declarations are checked once every provider has booted.
     */
    private function registerMetadata(): void
    {
        $this->app->booted(static fn ($app) => $app->make(MetadataRegistry::class)->validateConfigured());
    }

    private function registerPublishes(): void
    {
        $this->publishes([$this->packagePath('dist') => public_path(self::ASSET_PATH)], 'assets');
        $this->publishes([$this->packagePath('config', 'twill-wcms.php') => config_path('twill-wcms.php')], 'config');
        $this->publishes([
            $this->packagePath('views', 'site') => resource_path('views/vendor/'.self::VIEW_NAMESPACE.'/site'),
        ], 'views-site');
        $this->publishes([
            $this->packagePath('views', 'admin') => resource_path('views/vendor/'.self::VIEW_NAMESPACE.'/admin'),
        ], 'views-admin');
        // Twill reads settings sections only from the host's views, so they publish there rather than under vendor/.
        $this->publishes(array_combine(
            array_map(fn (string $group): string => $this->packagePath('views', 'twill', 'settings', $group), array_keys(SiteSettingsSchema::GROUPS)),
            array_map(SiteSettingsSchema::sectionDirectory(...), array_keys(SiteSettingsSchema::GROUPS)),
        ), 'twill-wcms-settings');
    }

    /**
     * Use an unwritten hot-file path so the host's Vite dev server cannot intercept package assets.
     */
    public static function vite(): Vite
    {
        return (new Vite)
            ->useBuildDirectory(self::ASSET_PATH)
            ->useHotFile(public_path(self::ASSET_PATH.'/hot'));
    }

    /**
     * Twill registers capsules in directory order, which would list Menus before Pages.
     */
    #[Override]
    protected function registerCapsules(string $directory): void
    {
        $discovered = array_map('basename', glob($this->packagePath('src', $directory, '*'), GLOB_ONLYDIR) ?: []);
        $ordered = array_values(array_intersect(self::CAPSULE_ORDER, $discovered));
        $remaining = array_diff($discovered, $ordered);
        sort($remaining);

        foreach ([...$ordered, ...$remaining] as $capsule) {
            $this->registerCapsule($capsule);
        }
    }

    /**
     * Twill derives automatic package-capsule links from the directory name, which resolves
     * `Menus` to a nonexistent `menuses` route; register links with the lowercase module slug.
     */
    #[Override]
    protected function registerCapsule(string $name): void
    {
        TwillCapsules::registerPackageCapsule(
            $name,
            $this->getCapsuleNamespace().'\\Twill\\Capsules\\'.$name,
            $this->packagePath('src', 'Twill', 'Capsules', $name),
            automaticNavigation: false,
        );

        $this->registerCapsuleNavigation($name);

        if ($name === 'Posts') {
            foreach (['PostCategories', 'PostTags'] as $taxonomy) {
                TwillCapsules::registerCapsule(new PostTaxonomyModule(
                    $taxonomy,
                    $this->getCapsuleNamespace().'\\Twill\\Capsules\\Posts',
                    $this->packagePath('src', 'Twill', 'Capsules', 'Posts'),
                    automaticNavigation: false,
                ));
            }
        }
    }

    private function registerCapsuleNavigation(string $name): void
    {
        $module = lcfirst($name);
        $legacyNavigation = config('twill-navigation', []);

        if ($legacyNavigation === []) {
            $link = NavigationLink::make()->forModule($module)->title($name);
            if ($name === 'Posts') {
                $link->setChildren([
                    NavigationLink::make()->forModule('postCategories')->title('Post categories'),
                    NavigationLink::make()->forModule('postTags')->title('Post tags'),
                ]);
            }
            TwillNavigation::addLink($link);

            return;
        }

        $legacyNavigation[$module] = ['title' => $name, 'module' => true];
        if ($name === 'Posts') {
            $legacyNavigation[$module]['primary_navigation'] = [
                'posts' => ['title' => 'Posts', 'module' => true],
                'postCategories' => ['title' => 'Post categories', 'module' => true],
                'postTags' => ['title' => 'Post tags', 'module' => true],
            ];
        }
        config(['twill-navigation' => $legacyNavigation]);
    }

    private function registerViews(): void
    {
        $this->loadViewsFrom($this->packagePath('views'), self::VIEW_NAMESPACE);
        // Twill resolves some module partials only by global name (e.g. `twill.menus.menuItems.create`).
        View::addLocation($this->packagePath('views', 'twill-conventions'));
        $this->registerRepeatersDirectory($this->packagePath('views', 'admin', 'repeaters'));
        View::composer(
            [self::VIEW_NAMESPACE.'::site.page', self::VIEW_NAMESPACE.'::site.post'],
            fn (\Illuminate\View\View $view) => $view->with('vite', self::vite()),
        );
    }

    private function registerAdminRoutes(): void
    {
        TwillRoutes::registerRoutes(
            $this->app->make('router'),
            TwillRoutes::getRouteGroupOptions(),
            TwillRoutes::getRouteMiddleware(),
            TwillRoutes::supportSubdomainRouting(),
            __NAMESPACE__.'\\Http\\Controllers',
            $this->packagePath('routes', 'twill.php'),
        );
    }

    private function registerBlocks(): void
    {
        TwillBlocks::registerComponentBlocks(
            __NAMESPACE__.'\\Twill\\Components\\Blocks',
            $this->packagePath('src', 'Twill', 'Components', 'Blocks'),
        );
    }

    private function registerBladeComponents(): void
    {
        Blade::component('wcms-image-wysiwyg', ImageWysiwyg::class);
    }

    private function packagePath(string ...$segments): string
    {
        return implode(DIRECTORY_SEPARATOR, [$this->getPackageDirectory(), ...$segments]);
    }
}

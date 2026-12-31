<?php

use Etdv\Wcms\ServiceProvider;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostUrl;
use Etdv\Wcms\Twill\Components\Blocks\Banner;
use Etdv\Wcms\Twill\Components\Blocks\Group;
use Etdv\Wcms\Twill\Components\Blocks\Image;
use Etdv\Wcms\Twill\Templates\ContentTemplates;
use Illuminate\Routing\Route;
use Illuminate\Support\Env;
use Illuminate\Support\ServiceProvider as LaravelServiceProvider;

it('publishes assets and configuration under the provider-scoped assets and config tags', function () {
    $assets = LaravelServiceProvider::pathsToPublish(ServiceProvider::class, 'assets');
    $config = LaravelServiceProvider::pathsToPublish(ServiceProvider::class, 'config');

    expect($assets)->toBe([dirname(__DIR__, 3).'/dist' => public_path('vendor/etdv/twill-wcms')])
        ->and($config)->toBe([dirname(__DIR__, 3).'/config/twill-wcms.php' => config_path('twill-wcms.php')]);
});

it('adds its compiled assets to the generic assets tag', function () {
    expect(LaravelServiceProvider::pathsToPublish(null, 'assets'))
        ->toHaveKey(dirname(__DIR__, 3).'/dist', public_path('vendor/etdv/twill-wcms'));
});

it('merges default configuration under the twill-wcms key', function () {
    expect(config('twill-wcms.pages.url_prefix'))->toBe('')
        ->and(config('twill-wcms.posts.url_prefix'))->toBe('blog')
        ->and(config('twill-wcms.default_crops.image_media'))->toBeArray();
});

it('lets published configuration override either module prefix independently', function (
    array $override,
    string $pagePrefix,
    string $postPrefix,
) {
    $published = config_path('twill-wcms.php');
    expect(file_exists($published))->toBeFalse();
    file_put_contents($published, '<?php return '.var_export($override, true).';');

    try {
        $this->refreshApplication();

        expect(config('twill-wcms.pages.url_prefix'))->toBe($pagePrefix)
            ->and(PostUrl::prefix())->toBe($postPrefix)
            ->and(config('twill-wcms.default_crops.image_media'))->toBeArray();
    } finally {
        unlink($published);
        $this->refreshApplication();
    }
})->with([
    'Pages only' => [['pages' => ['url_prefix' => 'company']], 'company', 'blog'],
    'Posts only' => [['posts' => ['url_prefix' => 'news']], '', 'news'],
]);

it('merges each module template list key by key from published configuration', function (
    array $override,
    array $pageTemplates,
    array $postTemplates,
) {
    $published = config_path('twill-wcms.php');
    expect(file_exists($published))->toBeFalse();
    file_put_contents($published, '<?php return '.var_export($override, true).';');

    try {
        $this->refreshApplication();

        $labels = fn (string $module): array => array_map(
            static fn ($template): string => $template->label,
            ContentTemplates::for($module)->all(),
        );

        expect($labels('pages'))->toBe($pageTemplates)
            ->and($labels('posts'))->toBe($postTemplates);
    } finally {
        unlink($published);
        $this->refreshApplication();
    }
})->with([
    'add a Page template' => [
        ['pages' => ['templates' => ['landing' => ['label' => 'Landing']]]],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank', 'landing' => 'Landing'],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
    ],
    'override a Post label only' => [
        ['posts' => ['templates' => ['full-width' => ['label' => 'Wide']]]],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
        ['default' => 'Default', 'full-width' => 'Wide', 'blank' => 'Blank'],
    ],
    'remove blank from Pages' => [
        ['pages' => ['templates' => ['blank' => false]]],
        ['default' => 'Default', 'full-width' => 'Full-width'],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
    ],
    'remove default from Posts' => [
        ['posts' => ['templates' => ['default' => false]]],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
    ],
    'override only the Page prefix' => [
        ['pages' => ['url_prefix' => 'company']],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
        ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
    ],
]);

it('keeps package flags when a host overrides only a template label', function () {
    $published = config_path('twill-wcms.php');
    expect(file_exists($published))->toBeFalse();
    $override = ['posts' => ['templates' => ['blank' => ['label' => 'Bare']]]];
    file_put_contents($published, '<?php return '.var_export($override, true).';');

    try {
        $this->refreshApplication();

        $blank = ContentTemplates::for('posts')->find('blank');
        expect([$blank->label, $blank->contained, $blank->header, $blank->footer])->toBe(['Bare', false, false, false]);
    } finally {
        unlink($published);
        $this->refreshApplication();
    }
});

it('replaces individual crop lists without dropping omitted lists', function (array $flexible) {
    $published = config_path('twill-wcms.php');
    expect(file_exists($published))->toBeFalse();
    $override = ['default_crops' => ['image_media' => ['flexible' => $flexible]]];
    file_put_contents($published, '<?php return '.var_export($override, true).';');

    try {
        $this->refreshApplication();

        $crops = [
            'default' => [['name' => 'default', 'ratio' => 0]],
            'mobile' => [['name' => 'mobile', 'ratio' => 1]],
            'flexible' => $flexible,
        ];

        expect(Image::getCrops())->toBe(['image_media' => $crops])
            ->and(Banner::getCrops())->toBe(['banner_side_image' => $crops, 'banner_background_image' => $crops])
            ->and(Group::getCrops())->toBe(['group_background_image' => $crops]);
    } finally {
        unlink($published);
        $this->refreshApplication();
    }
})->with([
    'one replacement crop' => [[['name' => 'square', 'ratio' => 1]]],
    'explicit empty list' => [[]],
]);

it('boots with the same partial overrides and defaults from cached configuration', function () {
    $published = config_path('twill-wcms.php');
    expect(file_exists($published))->toBeFalse();
    $routeSignatures = fn (): array => array_map(
        static fn (Route $route): array => [$route->methods(), $route->getDomain(), $route->uri(), $route->getActionName()],
        $this->app['router']->getRoutes()->getRoutes(),
    );
    $defaultRoutes = $routeSignatures();

    $cachePath = tempnam(sys_get_temp_dir(), 'wcms-config-');
    $environment = Env::getRepository();
    $previousCachePath = $environment->get('APP_CONFIG_CACHE');
    $environment->set('APP_CONFIG_CACHE', $cachePath);
    unlink($cachePath);

    $crop = [['name' => 'square', 'ratio' => 1]];
    $override = [
        'pages' => ['url_prefix' => 'company', 'templates' => ['landing' => ['label' => 'Landing'], 'blank' => false]],
        'posts' => ['templates' => ['full-width' => ['label' => 'Wide']]],
        'default_crops' => ['image_media' => ['flexible' => $crop]],
    ];
    file_put_contents($published, '<?php return '.var_export($override, true).';');

    try {
        $this->refreshApplication();
        $uncached = config('twill-wcms');
        expect($uncached['pages']['url_prefix'])->toBe('company')
            ->and($uncached['posts']['url_prefix'])->toBe('blog')
            ->and($uncached['default_crops']['image_media']['flexible'])->toBe($crop)
            ->and($uncached['default_crops']['image_media']['mobile'])->toBe([['name' => 'mobile', 'ratio' => 1]])
            ->and(ContentTemplates::for('pages')->keys())->toBe(['default', 'full-width', 'landing'])
            ->and(ContentTemplates::for('posts')->find('full-width')->label)->toBe('Wide')
            ->and(ContentTemplates::for('posts')->find('full-width')->contained)->toBeFalse()
            ->and($routeSignatures())->toBe($defaultRoutes);

        $this->artisan('config:cache')->assertSuccessful();
        $this->refreshApplication();

        expect($this->app->configurationIsCached())->toBeTrue()
            ->and(config('twill-wcms'))->toBe($uncached)
            ->and(ContentTemplates::for('pages')->keys())->toBe(['default', 'full-width', 'landing']);
    } finally {
        if (is_file($cachePath)) {
            unlink($cachePath);
        }
        if ($previousCachePath === null) {
            $environment->clear('APP_CONFIG_CACHE');
        } else {
            $environment->set('APP_CONFIG_CACHE', $previousCachePath);
        }
        unlink($published);
        $this->refreshApplication();
    }
});

<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\ServiceProvider;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Components\Blocks\Image;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->locale = (string) config('app.fallback_locale');
    $this->languages = [['value' => $this->locale, 'published' => true]];
});

it('serves package index and form pages', function (string $module, string $repository) {
    $item = app($repository)->create(['title' => [$this->locale => 'Namespaced'], 'slug' => 'namespaced', 'languages' => $this->languages]);

    $this->twillRequest('GET', $module, json: false)->assertOk();
    $this->twillRequest('GET', "{$module}/{$item->id}/edit", json: false)->assertOk();
})->with([
    'pages' => ['pages', PageRepository::class],
    'posts' => ['posts', PostRepository::class],
    'menus' => ['menus', MenuRepository::class],
]);

it('previews Pages and Posts with the package preview views', function (string $module, string $repository) {
    $item = app($repository)->create(['title' => [$this->locale => 'Preview title'], 'languages' => $this->languages]);

    $response = $this->twillRequest('PUT', "{$module}/preview/{$item->id}", [
        'title' => [$this->locale => 'Preview title'],
        'languages' => $this->languages,
        'activeLanguage' => $this->locale,
    ], json: false);

    $response->assertOk();
    expect((string) $response->getContent())->toContain('wcms-preview')->toContain('vendor/etdv/twill-wcms');
})->with([
    'pages' => ['pages', PageRepository::class],
    'posts' => ['posts', PostRepository::class],
]);

it('applies the template container to Page and Post previews', function (string $module, string $repository, string $template, bool $contained) {
    $item = app($repository)->create(['title' => [$this->locale => 'Preview title'], 'template' => $template, 'languages' => $this->languages]);

    $response = $this->twillRequest('PUT', "{$module}/preview/{$item->id}", [
        'title' => [$this->locale => 'Preview title'],
        'template' => $template,
        'languages' => $this->languages,
        'activeLanguage' => $this->locale,
    ], json: false);

    $document = new DOMDocument;
    @$document->loadHTML((string) $response->assertOk()->getContent());
    $wrapper = domElement((new DOMXPath($document))->query('//main/*[1]')?->item(0));
    $classes = preg_split('/\s+/', trim((string) $wrapper?->getAttribute('class'))) ?: [];

    expect(in_array('mx-auto', $classes, true))->toBe($contained);
})->with([
    'Page default' => ['pages', PageRepository::class, 'default', true],
    'Page full-width' => ['pages', PageRepository::class, 'full-width', false],
    'Post default' => ['posts', PostRepository::class, 'default', true],
    'Post full-width' => ['posts', PostRepository::class, 'full-width', false],
]);

it('renders the nested menu-item create partial', function () {
    $menu = app(MenuRepository::class)->create(['slug' => 'main', 'title' => [$this->locale => 'Main'], 'languages' => $this->languages]);

    $html = (string) $this->twillRequest('GET', "menus/{$menu->id}/menuItems", json: false)->assertOk()->getContent();

    expect($html)->toContain('wcms-menu-item-create-cancel');
});

it('is not replaced by a host view with the same unqualified name', function () {
    $hostViews = sys_get_temp_dir().'/wcms-host-views-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists("{$hostViews}/site/blocks");
    File::put("{$hostViews}/site/blocks/image.blade.php", 'HOST IMAGE VIEW');
    View::getFinder()->prependLocation($hostViews);

    try {
        expect(view('site.blocks.image')->render())->toBe('HOST IMAGE VIEW')
            ->and(blocksPackageViewsRenderImageBlock())->not->toContain('HOST IMAGE VIEW')
            ->toContain('block-image');
    } finally {
        File::deleteDirectory($hostViews);
    }
});

it('is replaced by a host vendor override', function () {
    $override = resource_path('views/vendor/twill-wcms/site/blocks/image.blade.php');
    expect(File::exists($override))->toBeFalse();
    File::ensureDirectoryExists(dirname($override));
    File::put($override, 'VENDOR OVERRIDE');

    try {
        // Laravel picks up vendor overrides when the namespace is registered, so register it again as a fresh boot would.
        View::getFinder()->replaceNamespace(ServiceProvider::VIEW_NAMESPACE, []);
        $provider = app()->getProvider(ServiceProvider::class);
        if (! $provider instanceof ServiceProvider) {
            throw new LogicException('The package service provider is not registered.');
        }
        (fn () => $this->registerViews())->call($provider);

        expect(blocksPackageViewsRenderImageBlock())->toBe('VENDOR OVERRIDE');
    } finally {
        File::deleteDirectory(resource_path('views/vendor/twill-wcms'));
        if (File::isEmptyDirectory(resource_path('views/vendor'))) {
            File::deleteDirectory(resource_path('views/vendor'));
        }
    }
});

function blocksPackageViewsRenderImageBlock(): string
{
    $image = new Image;
    $image->block = new Block(['content' => []]);
    $image->block->setRelation('medias', collect());

    return $image->render()->render();
}

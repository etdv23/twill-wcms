<?php

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\PageLinkableModule;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Models\PageTranslation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

beforeEach(function () {
    $this->registry = app(LinkableModuleRegistry::class);
});

it('registers Page as the default linkable module', function () {
    expect($this->registry->forModel(Page::class))->toBeInstanceOf(PageLinkableModule::class)
        ->and($this->registry->findByEndpointType((new Page)->getMorphClass()))->not->toBeNull();
});

describe('an opted-in linkable module', function () {
    beforeEach(function () {
        $this->futureModel = new class extends Model {};
        $this->futureModule = new class($this->futureModel::class) implements LinkableModule
        {
            public function __construct(
                private readonly string $class,
            ) {}

            public function modelClass(): string
            {
                return $this->class;
            }

            public function label(): string
            {
                return 'Posts';
            }

            public function moduleName(): string
            {
                return 'posts';
            }

            public function eagerLoads(): array
            {
                return [];
            }

            public function isAvailable(Model $model, string $locale): bool
            {
                return true;
            }

            public function url(Model $model, string $locale): string
            {
                return '/posts/example';
            }
        };

        $this->registry->register($this->futureModule);
    });

    it('is found by model class and endpoint type', function () {
        expect($this->registry->forModel($this->futureModel::class))->toBe($this->futureModule)
            ->and($this->registry->findByEndpointType($this->futureModel->getMorphClass()))->toBe($this->futureModule)
            ->and($this->registry->findByEndpointType('unregistered'))->toBeNull();
    });

    it('provides the URL of an available target', function () {
        expect($this->registry->availableUrl(new $this->futureModel, 'en'))->toBe('/posts/example');
    });

    it('cannot be registered twice', function () {
        expect(fn () => $this->registry->register($this->futureModule))->toThrow(LogicException::class);
    });
});

it('recognizes a Laravel morph-map alias as a registered endpoint type', function () {
    $originalMorphMap = Relation::morphMap() ?? [];
    Relation::morphMap(['wcms_page' => Page::class], false);

    try {
        expect($this->registry->findByEndpointType('wcms_page'))->toBe($this->registry->forModel(Page::class));
    } finally {
        Relation::morphMap($originalMorphMap, false);
    }
});

it('provides no URL for an unavailable or unregistered target', function (Model $target) {
    expect($this->registry->availableUrl($target, 'en'))->toBeNull();
})->with([
    'unpublished Page' => [fn () => new Page(['published' => false])],
    'unregistered model' => [fn () => new PageTranslation],
]);

it('makes only published Pages available through the Page adapter', function () {
    $locale = (string) config('app.fallback_locale');
    $pageAdapter = $this->registry->forModel(Page::class);
    $page = new Page([
        'published' => true,
        'public' => true,
    ]);
    $page->setRelation('translations', collect([
        new PageTranslation([
            'locale' => $locale,
            'active' => true,
        ]),
    ]));

    expect($pageAdapter?->isAvailable($page, $locale))->toBeTrue();

    $page->published = false;

    expect($pageAdapter->isAvailable($page, $locale))->toBeFalse();
});

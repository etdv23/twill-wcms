<?php

use A17\Twill\Facades\TwillCapsules;
use A17\Twill\Models\Behaviors\HasBlocks;
use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasNesting;
use A17\Twill\Models\Behaviors\HasPosition;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Illuminate\Support\Facades\Route;

it('keeps the post taxonomies inside the Posts capsule', function (string $taxonomy) {
    $capsules = dirname(__DIR__, 3).'/src/Twill/Capsules';

    expect($capsules.'/Posts')->toBeDirectory()
        ->and($capsules.'/'.$taxonomy)->not->toBeDirectory();
})->with(['PostCategories', 'PostTags']);

it('registers the capsule model, traits, admin routes and migrations', function (string $module, string $model, array $behaviors) {
    $capsule = TwillCapsules::getCapsuleForModule($module);
    $migrationPath = realpath($capsule->getMigrationsPath());

    expect($capsule->getModel())->toBe($model)
        ->and($capsule->path)->toBe(TwillCapsules::getCapsuleForModule('posts')->path)
        ->and(Route::has("twill.$module.index"))->toBeTrue()
        ->and($migrationPath)->not->toBeFalse()
        ->and(array_map('realpath', app('migrator')->paths()))->toContain($migrationPath)
        ->and(array_diff([HasTranslation::class, HasSlug::class, ...$behaviors], class_uses_recursive($model)))->toBe([]);
})->with([
    'posts' => ['posts', Post::class, [HasBlocks::class, HasMedias::class, HasRevisions::class]],
    'postCategories' => ['postCategories', PostCategory::class, [HasNesting::class, HasPosition::class]],
    'postTags' => ['postTags', PostTag::class, []],
]);

it('registers no public routes for the Posts capsule', function () {
    $publicRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => preg_match('/\\\\Capsules\\\\Posts\\\\/', $route->getActionName()) === 1
            && ! str_starts_with((string) $route->getName(), 'twill.'))
        ->map(fn ($route): string => $route->uri())
        ->values()
        ->all();

    expect($publicRoutes)->toBe([]);
});

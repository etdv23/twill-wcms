<?php

use Etdv\Wcms\Database\Seeders\DemoSeeder;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['translatable.locales' => ['en', 'vi']]);
    Storage::fake(config('twill.media_library.disk'));
});

it('seeds pages that render, and menus whose links resolve', function () {
    $this->seed(DemoSeeder::class);

    $pages = Page::query()->where('published', true)->get();
    expect($pages)->not->toBeEmpty();
    foreach ($pages as $page) {
        expect(trim(strip_tags($page->renderBlocks())))->not->toBe('', "Page [{$page->title}] renders nothing.");
    }

    foreach (['main', 'footer'] as $slug) {
        $items = app(MenuResolver::class)->resolve($slug)->items ?? [];
        expect($items)->not->toBeEmpty();
    }
    $nested = Page::query()->whereHas('slugs', fn ($query) => $query->where('slug', 'team'))->firstOrFail();
    expect($nested->permalinkPath('en'))->toBe('/about/team');
});

it('adds nothing when it runs again', function () {
    $counts = fn (): array => [Post::query()->count(), Page::query()->count(), MenuItem::query()->count()];

    $this->seed(DemoSeeder::class);
    $first = $counts();
    $this->seed(DemoSeeder::class);

    expect($counts())->toBe($first)->and(min($first))->toBeGreaterThan(0);
});

it('never publishes the hidden posts', function (array $locales) {
    config(['translatable.locales' => $locales]);

    $this->seed(DemoSeeder::class);

    $public = Post::query()->get()->filter(fn (Post $post): bool => $post->publicUrl('en') !== null)->pluck('title');
    expect($public)->not->toBeEmpty()
        ->and($public->filter(fn (?string $title): bool => str_starts_with((string) $title, 'Hidden')))->toBeEmpty();
})->with(['English and Vietnamese' => [['en', 'vi']], 'English only' => [['en']]]);

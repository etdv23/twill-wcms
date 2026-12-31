<?php

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Etdv\Wcms\Twill\Templates\ContentTemplate;

beforeEach(function () {
    $this->locale = (string) config('app.fallback_locale');
    $this->languages = [['value' => $this->locale, 'published' => true]];
});

it('stores the template and resolves its presentation', function (string $repository) {
    $item = app($repository)->create([
        'title' => [$this->locale => 'Wide entry'],
        'template' => 'full-width',
        'languages' => $this->languages,
    ])->fresh();

    expect($item->template)->toBe('full-width')
        ->and($item->contentTemplate())->toEqual(new ContentTemplate('full-width', 'Full-width', false, true, true));
})->with(['pages' => PageRepository::class, 'posts' => PostRepository::class]);

it('defaults a new entry to the default template', function (string $repository) {
    $item = app($repository)->create(['title' => [$this->locale => 'Plain'], 'languages' => $this->languages])->fresh();

    expect($item->template)->toBe('default')
        ->and($item->contentTemplate()->key)->toBe('default');
})->with(['pages' => PageRepository::class, 'posts' => PostRepository::class]);

it('resolves a stored key that is not in its list to default', function (string $model) {
    $item = new $model;
    $item->template = 'landing';

    expect($item->contentTemplate()->key)->toBe('default');

    $item->template = null;

    expect($item->contentTemplate()->key)->toBe('default');
})->with(['pages' => Page::class, 'posts' => Post::class]);

it('resolves each model against its own module list', function () {
    config(['twill-wcms.pages.templates.landing' => ['label' => 'Landing', 'header' => false]]);

    $page = new Page(['template' => 'landing']);
    $post = new Post(['template' => 'landing']);

    expect($page->contentTemplate())->toEqual(new ContentTemplate('landing', 'Landing', true, false, true))
        ->and($post->contentTemplate()->key)->toBe('default')
        ->and(Page::templates()->keys())->toContain('landing')
        ->and(Post::templates()->keys())->not->toContain('landing');
});

describe('admin requests', function () {
    beforeEach(function () {
        $this->actingAsTwillSuperadmin();
        $this->save = fn (string $module, int $id, string $template) => $this->twillRequest('PUT', "{$module}/{$id}", [
            'title' => [$this->locale => 'Entry'],
            'languages' => $this->languages,
            'template' => $template,
        ]);
    });

    it('saves a configured template', function (string $module, string $repository) {
        $item = app($repository)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);

        $this->save->call($this, $module, $item->id, 'blank')->assertOk();

        expect($item->fresh()?->template)->toBe('blank');
    })->with([
        'pages' => ['pages', PageRepository::class],
        'posts' => ['posts', PostRepository::class],
    ]);

    it('rejects a template that is not in the module list', function (string $module, string $repository) {
        $item = app($repository)->create(['title' => [$this->locale => 'Entry'], 'template' => 'full-width', 'languages' => $this->languages]);

        $this->save->call($this, $module, $item->id, 'does-not-exist')->assertStatus(422)->assertJsonValidationErrors('template', responseKey: null);

        expect($item->fresh()?->template)->toBe('full-width');
    })->with([
        'pages' => ['pages', PageRepository::class],
        'posts' => ['posts', PostRepository::class],
    ]);

    it('rejects a template the host removed from that module only', function () {
        config(['twill-wcms.pages.templates.blank' => false]);
        $page = app(PageRepository::class)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);
        $post = app(PostRepository::class)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);

        $this->save->call($this, 'pages', $page->id, 'blank')->assertStatus(422)->assertJsonValidationErrors('template', responseKey: null);
        $this->save->call($this, 'posts', $post->id, 'blank')->assertOk();
    });

    it('rejects a Pages-only template on a Post', function () {
        config(['twill-wcms.pages.templates.landing' => ['label' => 'Landing']]);
        $page = app(PageRepository::class)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);
        $post = app(PostRepository::class)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);

        $this->save->call($this, 'pages', $page->id, 'landing')->assertOk();
        $this->save->call($this, 'posts', $post->id, 'landing')->assertStatus(422)->assertJsonValidationErrors('template', responseKey: null);
    });
});

describe('admin forms', function () {
    beforeEach(function () {
        $this->actingAsTwillSuperadmin();
        $this->templateSelect = function (string $module, int $id, string $page = 'edit'): array {
            $uri = $page === 'edit' ? "{$module}/{$id}/edit" : "{$module}/{$page}";
            $html = (string) $this->twillRequest('GET', $uri, json: false)->assertOk()->getContent();
            preg_match('/name="template"\s+:options=\'([^\']*)\'/', $html, $options);
            preg_match("/name: 'template',\\s+value:\\s+(\"[^\"]*\")/", $html, $stored);
            expect($options)->not->toBeEmpty()->and($stored)->not->toBeEmpty();

            $decoded = json_decode(html_entity_decode($options[1]), true, flags: JSON_THROW_ON_ERROR);

            return ['options' => array_column($decoded, 'label', 'value'), 'selected' => json_decode($stored[1], flags: JSON_THROW_ON_ERROR)];
        };
    });

    it('lists the package templates with default preselected', function (string $module, string $repository) {
        $item = app($repository)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);

        expect(($this->templateSelect)($module, $item->id))->toBe([
            'options' => ['default' => 'Default', 'full-width' => 'Full-width', 'blank' => 'Blank'],
            'selected' => 'default',
        ]);
    })->with([
        'pages' => ['pages', PageRepository::class],
        'posts' => ['posts', PostRepository::class],
    ]);

    it('lists a Pages-only template on the Page form but not the Post form', function () {
        config(['twill-wcms.pages.templates.landing' => ['label' => 'Landing']]);
        $page = app(PageRepository::class)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);
        $post = app(PostRepository::class)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);

        expect(($this->templateSelect)('pages', $page->id)['options'])->toHaveKey('landing', 'Landing')
            ->and(($this->templateSelect)('posts', $post->id)['options'])->not->toHaveKey('landing');
    });

    it('shows the saved template in every locale', function (string $module, string $repository) {
        config(['translatable.locales' => ['en', 'vi']]);
        $languages = [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]];
        $item = app($repository)->create(['title' => ['en' => 'Entry', 'vi' => 'Bài'], 'languages' => $languages]);

        $this->twillRequest('PUT', "{$module}/{$item->id}", [
            'title' => ['en' => 'Entry', 'vi' => 'Bài'],
            'languages' => $languages,
            'template' => 'full-width',
        ])->assertOk();

        foreach (['en', 'vi'] as $locale) {
            app()->setLocale($locale);
            expect(($this->templateSelect)($module, $item->id)['selected'])->toBe('full-width');
        }
    })->with([
        'pages' => ['pages', PageRepository::class],
        'posts' => ['posts', PostRepository::class],
    ]);

    it('preselects default when the stored template is no longer configured', function (string $module, string $repository) {
        config(["twill-wcms.{$module}.templates.landing" => ['label' => 'Landing']]);
        $item = app($repository)->create(['title' => [$this->locale => 'Entry'], 'template' => 'landing', 'languages' => $this->languages]);
        config(["twill-wcms.{$module}.templates.landing" => false]);

        expect(($this->templateSelect)($module, $item->id)['selected'])->toBe('default');
    })->with([
        'pages' => ['pages', PageRepository::class],
        'posts' => ['posts', PostRepository::class],
    ]);

    it('restores the template stored in an earlier revision', function (string $module, string $repository) {
        $item = app($repository)->create(['title' => [$this->locale => 'Entry'], 'languages' => $this->languages]);
        $save = fn (string $template) => $this->twillRequest('PUT', "{$module}/{$item->id}", [
            'title' => [$this->locale => 'Entry'],
            'languages' => $this->languages,
            'template' => $template,
        ])->assertOk();

        $save('default');
        $revision = $item->revisions()->latest('id')->firstOrFail();
        $save('blank');

        $restored = ($this->templateSelect)($module, $item->id, "restoreRevision/{$item->id}?revisionId={$revision->id}");

        expect($restored['selected'])->toBe('default')
            ->and($item->fresh()?->template)->toBe('blank');
    })->with([
        'pages' => ['pages', PageRepository::class],
        'posts' => ['posts', PostRepository::class],
    ]);
});

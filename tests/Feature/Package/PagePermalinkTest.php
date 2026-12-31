<?php

use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;

it('provides Twill the configured base, translated ancestors and editable leaf slugs', function () {
    config([
        'app.url' => 'https://example.test',
        'translatable.locales' => ['en', 'fr'],
        'twill-wcms.pages.url_prefix' => '/company/',
    ]);
    $this->actingAsTwillSuperadmin();
    $pages = app(PageRepository::class);
    $languages = [['value' => 'en', 'published' => true], ['value' => 'fr', 'published' => true]];
    $parent = $pages->create(['title' => ['en' => 'About', 'fr' => 'Famille'], 'languages' => $languages]);
    $child = $pages->create(['title' => ['en' => 'Team', 'fr' => 'Equipe'], 'languages' => $languages]);
    $child->appendToNode($parent)->save();

    $this->twillRequest('GET', "pages/{$parent->id}/edit", json: false)
        ->assertOk()
        ->assertViewHas('baseUrl', 'https://example.test/{preview}/company/')
        ->assertViewHas('localizedPermalinkBase', []);

    $this->twillRequest('GET', "pages/{$child->id}/edit", json: false)
        ->assertOk()
        ->assertViewHas('baseUrl', 'https://example.test/{preview}/company/')
        ->assertViewHas('localizedPermalinkBase', ['en' => 'about', 'fr' => 'famille'])
        ->assertViewHas('form_fields', fn (array $fields): bool => $fields['translations']['slug'] === [
            'en' => 'team',
            'fr' => 'equipe',
        ])
        ->assertViewHas('previewUrl', fn (string $url): bool => str_ends_with($url, "/pages/preview/{$child->id}"));
});

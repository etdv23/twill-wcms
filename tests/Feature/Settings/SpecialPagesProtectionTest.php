<?php

use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;

const HOME_PAGE_MESSAGE = "This page is the site's home page.";

const NOT_FOUND_PAGE_MESSAGE = "This page is the site's not-found page.";

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->home = siteSettingsPage('Welcome');
    $this->notFound = siteSettingsPage('Lost');
    $this->other = siteSettingsPage('About');

    saveSiteSettings([SiteSettingsSchema::SECTION_PAGES => ['browsers' => [
        SiteSettingsSchema::HOME_PAGE => siteSettingsPagePick($this->home),
        SiteSettingsSchema::NOT_FOUND_PAGE => siteSettingsPagePick($this->notFound),
    ]]])->assertOk();
});

it('refuses to unpublish the home page from its form', function () {
    $this->twillRequest('PUT', "pages/{$this->home->id}", [
        'title' => ['en' => 'Welcome'],
        'languages' => [['value' => 'en', 'published' => true]],
        'published' => false,
    ])->assertStatus(422)->assertSee(HOME_PAGE_MESSAGE, false);

    expect($this->home->fresh()->published)->toBeTruthy();
});

it('refuses to unpublish the home page from the listing toggle', function () {
    $response = $this->twillRequest('PUT', 'pages/publish', ['id' => $this->home->id, 'active' => true]);

    expect((string) $response->getContent())->toContain(HOME_PAGE_MESSAGE)
        ->and($this->home->fresh()->published)->toBeTruthy();
});

it('refuses a bulk unpublication that includes the not-found page', function () {
    $response = $this->twillRequest('POST', 'pages/bulkPublish', ['ids' => "{$this->other->id},{$this->notFound->id}", 'publish' => false]);

    expect((string) $response->getContent())->toContain(NOT_FOUND_PAGE_MESSAGE)
        ->and(Page::query()->whereKey([$this->other->id, $this->notFound->id])->where('published', true)->count())->toBe(2);
});

it('refuses to delete the not-found page', function () {
    $response = $this->twillRequest('DELETE', "pages/{$this->notFound->id}");

    expect((string) $response->getContent())->toContain(NOT_FOUND_PAGE_MESSAGE)
        ->and(Page::query()->whereKey($this->notFound->id)->exists())->toBeTrue();
});

it('refuses a bulk deletion that includes the home page', function () {
    $response = $this->twillRequest('POST', 'pages/bulkDelete', ['ids' => "{$this->other->id},{$this->home->id}"]);

    expect((string) $response->getContent())->toContain(HOME_PAGE_MESSAGE)
        ->and(Page::query()->whereKey([$this->other->id, $this->home->id])->count())->toBe(2);
});

it('lets other Pages be unpublished and deleted', function () {
    $this->twillRequest('PUT', 'pages/publish', ['id' => $this->other->id, 'active' => true])->assertOk();
    expect($this->other->fresh()->published)->toBeFalsy();

    $this->twillRequest('DELETE', "pages/{$this->other->id}")->assertOk();
    expect(Page::query()->whereKey($this->other->id)->exists())->toBeFalse();
});

it('removes the protection once another Page is configured', function () {
    saveSiteSettings([SiteSettingsSchema::SECTION_PAGES => ['browsers' => [
        SiteSettingsSchema::HOME_PAGE => siteSettingsPagePick($this->other),
    ]]])->assertOk();
    app(SiteSettings::class)->flush();

    $this->twillRequest('PUT', 'pages/publish', ['id' => $this->home->id, 'active' => true])->assertOk();
    expect($this->home->fresh()->published)->toBeFalsy();

    $this->twillRequest('DELETE', "pages/{$this->notFound->id}")->assertOk();
    expect(Page::query()->whereKey($this->notFound->id)->exists())->toBeFalse();
});

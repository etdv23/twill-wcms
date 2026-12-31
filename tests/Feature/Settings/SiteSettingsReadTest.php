<?php

use A17\Twill\Models\AppSetting;
use Etdv\Wcms\Settings\ContactDetails;
use Etdv\Wcms\Settings\SeoData;
use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['app.name' => 'Example', 'translatable.locales' => ['en', 'vi'], 'translatable.fallback_locale' => 'en']);
});

function siteSettings(): SiteSettings
{
    $settings = app(SiteSettings::class);
    $settings->flush();

    return $settings;
}

it('reads every value as empty before the settings exist', function () {
    expect(AppSetting::query()->whereIn('name', array_keys(SiteSettingsSchema::GROUPS))->exists())->toBeFalse();
    $settings = siteSettings();

    expect($settings->siteName())->toBe('Example')
        ->and($settings->tagline())->toBeNull()
        ->and($settings->logo())->toBeNull()
        ->and($settings->favicon())->toBeNull()
        ->and($settings->titlePattern())->toBe(SiteSettings::DEFAULT_TITLE_PATTERN)
        ->and($settings->defaultDescription())->toBeNull()
        ->and($settings->defaultShareImage())->toBeNull()
        ->and($settings->discourageIndexing())->toBeFalse()
        ->and($settings->contact())->toEqual(new ContactDetails)
        ->and($settings->copyright())->toBeNull()
        ->and($settings->homePage())->toBeNull()
        ->and($settings->notFoundPage())->toBeNull();
});

it('reads every value as empty while the sections are unsaved', function () {
    foreach (array_keys(SiteSettingsSchema::GROUPS) as $group) {
        siteSettingsGroup($group);
    }

    expect(siteSettings()->siteName())->toBe('Example')
        ->and(siteSettings()->contact()->isEmpty())->toBeTrue();
});

it('falls back to the application name when the site name is blank', function () {
    saveSiteSettings([SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => '  ']]])->assertOk();

    expect(siteSettings()->siteName())->toBe('Example');
});

it('reads the site name the same in every locale', function () {
    saveSiteSettings([SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => 'Acme']]])->assertOk();
    app()->setLocale('vi');

    expect(siteSettings()->siteName())->toBe('Acme');
});

it('reads translated values in the current locale and falls back to the fallback locale', function () {
    saveSiteSettings([
        SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::TAGLINE => ['en' => 'Hello', 'vi' => 'Xin chào']]],
        SiteSettingsSchema::SECTION_CONTACT => ['content' => [SiteSettingsSchema::ADDRESS => ['en' => '1 Main St', 'vi' => '']]],
    ])->assertOk();

    app()->setLocale('vi');

    expect(siteSettings()->tagline())->toBe('Xin chào')
        ->and(siteSettings()->contact()->address)->toBe('1 Main St');
});

it('reads the contact details', function () {
    saveSiteSettings([SiteSettingsSchema::SECTION_CONTACT => ['content' => [
        SiteSettingsSchema::EMAIL => 'hello@example.com',
        SiteSettingsSchema::PHONE => '+84 123',
        SiteSettingsSchema::ADDRESS => ['en' => '1 Main St'],
        SiteSettingsSchema::OPENING_HOURS => ['en' => 'Mon–Fri 9–17'],
    ]]])->assertOk();

    expect(siteSettings()->contact())->toEqual(new ContactDetails('hello@example.com', '+84 123', '1 Main St', 'Mon–Fri 9–17'));
});

it('fills the current year into the copyright line', function () {
    Carbon::setTestNow('2026-03-01');
    saveSiteSettings([SiteSettingsSchema::SECTION_LEGAL => ['content' => [SiteSettingsSchema::COPYRIGHT => '© {year} Acme, {year}']]])->assertOk();

    expect(siteSettings()->copyright())->toBe('© 2026 Acme, 2026');
});

it('reads the logo, favicon and share image', function () {
    saveSiteSettings([
        SiteSettingsSchema::SECTION_IDENTITY => ['medias' => [
            SiteSettingsSchema::LOGO => siteSettingsMedia(alt: 'Acme logo'),
            SiteSettingsSchema::FAVICON => siteSettingsMedia(['square']),
        ]],
        SiteSettingsSchema::SECTION_SEO => ['medias' => [SiteSettingsSchema::SHARE_IMAGE => siteSettingsMedia()]],
    ])->assertOk();

    $settings = siteSettings();

    expect($settings->logo()?->url)->not->toBe('')
        ->and($settings->logo()?->alt)->toBe('Acme logo')
        ->and($settings->defaultShareImage()?->url)->not->toBe('')
        ->and($settings->favicon()?->iconUrl)->toContain('w=32')->toContain('fm=png')
        ->and($settings->favicon()?->appleTouchIconUrl)->toContain('w=180');
});

it('marks pages noindex only while search engines are discouraged', function (bool $discouraged, ?string $robots) {
    saveSiteSettings([SiteSettingsSchema::SECTION_SEO => ['content' => [SiteSettingsSchema::DISCOURAGE_INDEXING => $discouraged]]])->assertOk();

    expect(siteSettings()->robots())->toBe($robots);
})->with([
    'on' => [true, SeoData::NOINDEX],
    'off' => [false, null],
]);

it('loads all three groups with one query per request', function () {
    saveSiteSettings([
        SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => 'Acme']],
        SiteSettingsSchema::SECTION_SEO => ['content' => [SiteSettingsSchema::DEFAULT_DESCRIPTION => ['en' => 'Default']]],
        SiteSettingsSchema::SECTION_CONTACT => ['content' => [SiteSettingsSchema::EMAIL => 'hello@example.com']],
    ])->assertOk();
    $settings = siteSettings();
    $queries = 0;
    DB::listen(function (QueryExecuted $query) use (&$queries) {
        if (str_contains($query->sql, 'app_settings')) {
            $queries++;
        }
    });

    expect($settings->siteName())->toBe('Acme')
        ->and($settings->tagline())->toBeNull()
        ->and($settings->defaultDescription())->toBe('Default')
        ->and($settings->contact()->email)->toBe('hello@example.com')
        ->and($settings->copyright())->toBeNull()
        ->and($queries)->toBe(1);
});

it('shows a saved change on the next read without a cache clear', function () {
    saveSiteSettings([SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => 'Before']]])->assertOk();
    $settings = app(SiteSettings::class);
    expect($settings->siteName())->toBe('Before');

    saveSiteSettings([SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => 'After']]])->assertOk();

    expect(app(SiteSettings::class)->siteName())->toBe('After');
});

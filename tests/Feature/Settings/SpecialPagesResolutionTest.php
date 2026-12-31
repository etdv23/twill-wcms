<?php

use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;

beforeEach(fn () => $this->actingAsTwillSuperadmin());

function configureSpecialPages(?Page $home = null, ?Page $notFound = null): SiteSettings
{
    $browsers = array_filter([
        SiteSettingsSchema::HOME_PAGE => $home ? siteSettingsPagePick($home) : null,
        SiteSettingsSchema::NOT_FOUND_PAGE => $notFound ? siteSettingsPagePick($notFound) : null,
    ]);
    saveSiteSettings([SiteSettingsSchema::SECTION_PAGES => ['browsers' => $browsers]])->assertOk();

    return app(SiteSettings::class);
}

it('resolves the configured home and not-found pages', function () {
    $home = siteSettingsPage('Welcome');
    $notFound = siteSettingsPage('Lost');

    $settings = configureSpecialPages($home, $notFound);

    expect($settings->homePage()?->id)->toBe($home->id)
        ->and($settings->homePageOrFallback()?->id)->toBe($home->id)
        ->and($settings->notFoundPage()?->id)->toBe($notFound->id)
        ->and($settings->roleOf($home))->toBe(SiteSettings::ROLE_HOME)
        ->and($settings->roleOf($notFound))->toBe(SiteSettings::ROLE_NOT_FOUND)
        ->and($settings->isHomePage($home))->toBeTrue()
        ->and($settings->isNotFoundPage($notFound))->toBeTrue();
});

it('falls back to the root Page with the home slug while no home page is configured', function () {
    $legacyHome = siteSettingsPage('Home', 'home');
    $settings = configureSpecialPages();

    expect($settings->homePage())->toBeNull()
        ->and($settings->homePageOrFallback()?->id)->toBe($legacyHome->id)
        ->and($settings->isHomePage($legacyHome))->toBeTrue();
});

it('ignores the home slug fallback once a home page is configured', function () {
    $legacyHome = siteSettingsPage('Home', 'home');
    $settings = configureSpecialPages(siteSettingsPage('Welcome'));

    expect($settings->isHomePage($legacyHome))->toBeFalse();
});

it('resolves nothing for a configured Page that is not public', function (string $state) {
    $home = siteSettingsPage('Welcome');
    $notFound = siteSettingsPage('Lost');
    $settings = configureSpecialPages($home, $notFound);

    foreach ([$home, $notFound] as $page) {
        match ($state) {
            'unpublished' => $page->forceFill(['published' => false])->save(),
            'expired' => $page->forceFill(['publish_end_date' => now()->subDay()])->save(),
            'inactive locale' => $page->translations()->update(['active' => false]),
            default => throw new InvalidArgumentException("Unknown state [{$state}]."),
        };
    }
    $settings->flush();

    expect($settings->homePage())->toBeNull()
        ->and($settings->homePageOrFallback())->toBeNull()
        ->and($settings->notFoundPage())->toBeNull()
        ->and($settings->roleOf($home))->toBe(SiteSettings::ROLE_HOME);
})->with(['unpublished', 'expired', 'inactive locale']);

it('resolves nothing when neither a home page nor a home slug exists', function () {
    siteSettingsPage('About');

    expect(configureSpecialPages()->homePageOrFallback())->toBeNull();
});

it('gives no role to other Pages', function () {
    $other = siteSettingsPage('About');

    expect(configureSpecialPages(siteSettingsPage('Welcome'))->roleOf($other))->toBeNull();
});

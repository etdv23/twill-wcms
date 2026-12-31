<?php

use A17\Twill\Models\User;
use Etdv\Wcms\Settings\SettingsServiceProvider;
use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Illuminate\Support\Facades\Gate;

/**
 * Signs in a Twill user with the given role key, as stored by Twill when permissions management is off.
 */
function actingAsTwillRole(string $role): User
{
    $user = User::query()->forceCreate([
        'name' => "WCMS {$role}",
        'email' => 'wcms-'.strtolower($role).'-'.strtolower(str()->random(8)).'@example.com',
        'role' => $role,
        'published' => true,
        'registered_at' => now(),
    ]);
    test()->actingAs($user, 'twill_users');

    return $user;
}

/**
 * A value to save in one section of each group, read back with `$read`.
 *
 * @return array<string, array{0: string, 1: Closure(string): array<string, array{content: array<string, string>}>, 2: Closure(SiteSettings): ?string}>
 */
function siteSettingsGroupSamples(): array
{
    return [
        'site' => [
            SiteSettingsSchema::GROUP_SITE,
            fn (string $value) => [SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => $value]]],
            fn (SiteSettings $settings) => $settings->siteName(),
        ],
        'metadata' => [
            SiteSettingsSchema::GROUP_METADATA,
            fn (string $value) => [SiteSettingsSchema::SECTION_SEO => ['content' => [SiteSettingsSchema::TITLE_PATTERN => $value.' {title}']]],
            fn (SiteSettings $settings) => $settings->titlePattern(),
        ],
        'contact' => [
            SiteSettingsSchema::GROUP_CONTACT,
            fn (string $value) => [SiteSettingsSchema::SECTION_CONTACT => ['content' => [SiteSettingsSchema::PHONE => $value]]],
            fn (SiteSettings $settings) => $settings->contact()->phone,
        ],
    ];
}

dataset('settings groups', siteSettingsGroupSamples());

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    foreach (array_keys(SiteSettingsSchema::GROUPS) as $group) {
        siteSettingsGroup($group);
    }
});

function freshSiteSettings(): SiteSettings
{
    $settings = app(SiteSettings::class);
    $settings->flush();

    return $settings;
}

it('lets an administrator open and save each group', function (string $role, string $group, Closure $sections, Closure $read) {
    actingAsTwillRole($role);

    $this->twillRequest('GET', 'settings/list/'.$group, json: false)->assertOk();
    saveSiteSettings($sections('Acme'))->assertOk();

    expect($read(freshSiteSettings()))->toContain('Acme');
})->with(['ADMIN', 'SUPERADMIN'])->with('settings groups');

it('refuses each group form to a publisher', function (string $group) {
    actingAsTwillRole('PUBLISHER');

    $this->twillRequest('GET', 'settings/list/'.$group, json: false)->assertForbidden();
})->with(array_keys(SiteSettingsSchema::GROUPS));

it('refuses a direct save of each group from a publisher without storing anything', function (string $group, Closure $sections, Closure $read) {
    saveSiteSettings($sections('Before'))->assertOk();
    actingAsTwillRole('PUBLISHER');

    saveSiteSettings($sections('Injected'))->assertForbidden();

    expect($read(freshSiteSettings()))->toContain('Before');
})->with('settings groups');

it('hides every settings tab from users who may not manage them', function (string $role) {
    actingAsTwillRole($role);

    $html = (string) $this->twillRequest('GET', 'pages', json: false)->assertOk()->getContent();
    foreach (array_keys(SiteSettingsSchema::GROUPS) as $group) {
        expect($html)->not->toContain(siteSettingsUrl($group));
    }
})->with(['PUBLISHER', 'VIEWONLY']);

it('lets the host redefine who may manage the settings', function () {
    Gate::define(SettingsServiceProvider::MANAGE_ABILITY, static fn (User $user): bool => $user->getAttribute('role') === 'PUBLISHER');
    actingAsTwillRole('PUBLISHER');

    saveSiteSettings([SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => 'Host rule']]])->assertOk();

    expect(freshSiteSettings()->siteName())->toBe('Host rule');
});

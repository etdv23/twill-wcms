<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\Settings\SiteSettingsSchema;

beforeEach(fn () => $this->actingAsTwillSuperadmin());

/**
 * @return array<string, mixed>
 */
function siteSettingsContent(string $section): array
{
    $block = siteSettingsGroup(SiteSettingsSchema::groupOf($section))->blocks->firstWhere('editor_name', $section);

    return $block instanceof Block ? (array) $block->content : [];
}

it('shows each group with only its own sections', function (string $group) {
    siteSettingsGroup($group);
    $html = (string) $this->twillRequest('GET', 'settings/list/'.$group, json: false)->assertOk()->getContent();

    foreach (SiteSettingsSchema::GROUPS as $owner => $definition) {
        foreach ($definition['sections'] as $section) {
            $component = 'a17-block-appSettings-'.$owner.'-'.$section;
            $owner === $group ? expect($html)->toContain($component) : expect($html)->not->toContain($component);
        }
    }
})->with(array_keys(SiteSettingsSchema::GROUPS));

it('rejects an invalid contact email without changing any contact setting', function () {
    saveSiteSettings([SiteSettingsSchema::SECTION_CONTACT => ['content' => [
        SiteSettingsSchema::EMAIL => 'hello@example.com',
        SiteSettingsSchema::PHONE => '+84 1',
    ]]])->assertOk();

    saveSiteSettings([SiteSettingsSchema::SECTION_CONTACT => ['content' => [
        SiteSettingsSchema::EMAIL => 'not-an-email',
        SiteSettingsSchema::PHONE => '+84 2',
    ]]])->assertStatus(422);

    expect(siteSettingsContent(SiteSettingsSchema::SECTION_CONTACT)[SiteSettingsSchema::EMAIL] ?? null)->toBe('hello@example.com')
        ->and(siteSettingsContent(SiteSettingsSchema::SECTION_CONTACT)[SiteSettingsSchema::PHONE] ?? null)->toBe('+84 1');
});

it('stores the site name and copyright once for all locales', function () {
    saveSiteSettings([
        SiteSettingsSchema::SECTION_IDENTITY => ['content' => [SiteSettingsSchema::SITE_NAME => 'Acme']],
        SiteSettingsSchema::SECTION_LEGAL => ['content' => [SiteSettingsSchema::COPYRIGHT => '© {year} Acme']],
    ])->assertOk();

    expect(siteSettingsContent(SiteSettingsSchema::SECTION_IDENTITY)[SiteSettingsSchema::SITE_NAME])->toBe('Acme')
        ->and(siteSettingsContent(SiteSettingsSchema::SECTION_LEGAL)[SiteSettingsSchema::COPYRIGHT])->toBe('© {year} Acme');
});

it('stores translated fields per locale', function (string $section, string $field) {
    saveSiteSettings([$section => ['content' => [$field => ['en' => 'English', 'vi' => 'Tiếng Việt']]]])->assertOk();

    expect(siteSettingsContent($section)[$field])->toEqual(['en' => 'English', 'vi' => 'Tiếng Việt']);
})->with([
    'tagline' => [SiteSettingsSchema::SECTION_IDENTITY, SiteSettingsSchema::TAGLINE],
    'default description' => [SiteSettingsSchema::SECTION_SEO, SiteSettingsSchema::DEFAULT_DESCRIPTION],
    'address' => [SiteSettingsSchema::SECTION_CONTACT, SiteSettingsSchema::ADDRESS],
    'opening hours' => [SiteSettingsSchema::SECTION_CONTACT, SiteSettingsSchema::OPENING_HOURS],
]);

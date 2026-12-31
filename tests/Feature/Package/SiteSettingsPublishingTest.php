<?php

use A17\Twill\Facades\TwillAppSettings;
use Etdv\Wcms\ServiceProvider;
use Etdv\Wcms\Settings\SettingsServiceProvider;
use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider as LaravelServiceProvider;

/**
 * Runs the callback with the given groups' host section folders absent (all groups by default),
 * restoring whatever the host had afterwards.
 *
 * @param  list<string>|null  $groups
 */
function withoutHostSettingsSections(Closure $callback, ?array $groups = null): void
{
    $files = new Filesystem;
    $groups ??= array_keys(SiteSettingsSchema::GROUPS);
    $settingsDirectory = dirname(SiteSettingsSchema::sectionDirectory(SiteSettingsSchema::GROUP_SITE));
    $created = null;
    if (! is_dir($settingsDirectory)) {
        $created = is_dir(dirname($settingsDirectory)) ? $settingsDirectory : dirname($settingsDirectory);
    }
    $backups = [];

    foreach ($groups as $group) {
        $directory = SiteSettingsSchema::sectionDirectory($group);
        if (is_dir($directory)) {
            $backups[$directory] = $directory.'.bak-'.str()->random(8);
            $files->moveDirectory($directory, $backups[$directory]);
        }
    }

    try {
        $callback();
    } finally {
        foreach ($groups as $group) {
            $directory = SiteSettingsSchema::sectionDirectory($group);
            $files->deleteDirectory($directory);
            if (isset($backups[$directory])) {
                $files->moveDirectory($backups[$directory], $directory);
            }
        }

        if ($created !== null) {
            $files->deleteDirectory($created);
        }
    }
}

/**
 * @return list<string>
 */
function hostSectionFiles(string $group): array
{
    return collect(glob(SiteSettingsSchema::sectionDirectory($group).'/*.blade.php') ?: [])
        ->map(fn (string $path): string => basename($path, '.blade.php'))
        ->sort()->values()->all();
}

it('publishes every group folder under a package-specific tag', function () {
    $paths = LaravelServiceProvider::pathsToPublish(ServiceProvider::class, 'twill-wcms-settings');
    $package = dirname(__DIR__, 3).'/views/twill/settings';

    expect($paths)->toBe([
        $package.'/site' => resource_path('views/twill/settings/site'),
        $package.'/global-metadata' => resource_path('views/twill/settings/global-metadata'),
        $package.'/contact' => resource_path('views/twill/settings/contact'),
    ]);
});

it('copies each group section files to its host folder', function () {
    withoutHostSettingsSections(function () {
        Artisan::call('vendor:publish', ['--tag' => 'twill-wcms-settings']);

        foreach (SiteSettingsSchema::GROUPS as $group => $definition) {
            expect(hostSectionFiles($group))->toBe(collect($definition['sections'])->sort()->values()->all());
        }
    });
});

it('keeps host edits when publishing again without --force', function () {
    withoutHostSettingsSections(function () {
        Artisan::call('vendor:publish', ['--tag' => 'twill-wcms-settings']);
        $legal = SiteSettingsSchema::sectionDirectory(SiteSettingsSchema::GROUP_SITE).'/legal.blade.php';
        file_put_contents($legal, 'host edit');

        Artisan::call('vendor:publish', ['--tag' => 'twill-wcms-settings']);

        expect(file_get_contents($legal))->toBe('host edit');
    });
});

it('names every schema field in its section file', function (string $section, array $fields) {
    $group = SiteSettingsSchema::groupOf($section);
    $contents = (string) file_get_contents(dirname(__DIR__, 3)."/views/twill/settings/{$group}/{$section}.blade.php");

    foreach ($fields as $field) {
        expect($contents)->toContain('name="'.$field.'"');
    }
})->with([
    'identity' => [SiteSettingsSchema::SECTION_IDENTITY, [SiteSettingsSchema::SITE_NAME, SiteSettingsSchema::TAGLINE, SiteSettingsSchema::LOGO, SiteSettingsSchema::FAVICON]],
    'seo' => [SiteSettingsSchema::SECTION_SEO, [SiteSettingsSchema::TITLE_PATTERN, SiteSettingsSchema::DEFAULT_DESCRIPTION, SiteSettingsSchema::SHARE_IMAGE, SiteSettingsSchema::DISCOURAGE_INDEXING]],
    'contact' => [SiteSettingsSchema::SECTION_CONTACT, [SiteSettingsSchema::EMAIL, SiteSettingsSchema::PHONE, SiteSettingsSchema::ADDRESS, SiteSettingsSchema::OPENING_HOURS]],
    'legal' => [SiteSettingsSchema::SECTION_LEGAL, [SiteSettingsSchema::COPYRIGHT]],
    'pages' => [SiteSettingsSchema::SECTION_PAGES, [SiteSettingsSchema::HOME_PAGE, SiteSettingsSchema::NOT_FOUND_PAGE]],
]);

it('registers no group while the sections are unpublished', function () {
    withoutHostSettingsSections(function () {
        TwillAppSettings::swap(new A17\Twill\TwillAppSettings);
        $this->actingAsTwillSuperadmin();

        expect(SettingsServiceProvider::registerGroups())->toBe([])
            ->and(TwillAppSettings::getAllGroups())->toBe([]);

        $html = (string) $this->twillRequest('GET', 'pages', json: false)->assertOk()->getContent();
        foreach (array_keys(SiteSettingsSchema::GROUPS) as $group) {
            expect($html)->not->toContain(siteSettingsUrl($group));
        }
        $this->get('/')->assertOk();
    });
});

it('registers only the groups whose sections are published', function () {
    siteSettingsGroup();

    withoutHostSettingsSections(function () {
        TwillAppSettings::swap(new A17\Twill\TwillAppSettings);
        $this->actingAsTwillSuperadmin();

        expect(SettingsServiceProvider::registerGroups())->toBe([SiteSettingsSchema::GROUP_SITE, SiteSettingsSchema::GROUP_METADATA])
            ->and(app(SiteSettings::class)->contact()->isEmpty())->toBeTrue();

        $html = (string) $this->twillRequest('GET', 'settings/list/'.SiteSettingsSchema::GROUP_SITE, json: false)->assertOk()->getContent();
        expect($html)->toContain(siteSettingsUrl(SiteSettingsSchema::GROUP_METADATA))
            ->not->toContain(siteSettingsUrl(SiteSettingsSchema::GROUP_CONTACT));
    }, [SiteSettingsSchema::GROUP_CONTACT]);
});

it('lists the groups as tabs in order, with Settings opening the Site tab', function () {
    $this->actingAsTwillSuperadmin();
    siteSettingsGroup();

    $html = (string) $this->twillRequest('GET', 'settings/list/'.SiteSettingsSchema::GROUP_SITE, json: false)->assertOk()->getContent();
    $positions = array_map(
        fn (string $group): int|false => strpos($html, 'href="'.siteSettingsUrl($group).'"'),
        array_keys(SiteSettingsSchema::GROUPS),
    );

    expect($positions)->not->toContain(false)
        ->and($positions)->toBe(collect($positions)->sort()->values()->all());

    foreach (SiteSettingsSchema::GROUPS as $definition) {
        expect($html)->toContain($definition['label']);
    }

    $pagesHtml = (string) $this->twillRequest('GET', 'pages', json: false)->assertOk()->getContent();
    expect($pagesHtml)->toContain(siteSettingsUrl(SiteSettingsSchema::GROUP_SITE))
        ->not->toContain(siteSettingsUrl(SiteSettingsSchema::GROUP_CONTACT));
});

it('adds default crops for the settings media fields', function () {
    expect(config('twill.block_editor.crops'))->toHaveKeys([SiteSettingsSchema::LOGO, SiteSettingsSchema::FAVICON, SiteSettingsSchema::SHARE_IMAGE]);
});

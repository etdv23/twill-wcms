<?php

use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Models\AppSetting;
use A17\Twill\Models\Media;
use Etdv\Wcms\Settings\SettingsServiceProvider;
use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Etdv\Wcms\Tests\TestCase;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/TestCase.php';
require_once __DIR__.'/support/submitted-blocks.php';

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

function domElement(?DOMNode $node): ?DOMElement
{
    return $node instanceof DOMElement ? $node : null;
}

/**
 * Parses rendered markup for XPath queries, under a `/body` root.
 */
function htmlXPath(?string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR);

    return new DOMXPath($document);
}

/**
 * Makes a site settings group available: copies any group's package section files the host has not
 * published (removing them when the test run ends), registers the groups and creates the group's rows.
 */
function siteSettingsGroup(string $group = SiteSettingsSchema::GROUP_SITE): AppSetting
{
    foreach (array_keys(SiteSettingsSchema::GROUPS) as $name) {
        $directory = SiteSettingsSchema::sectionDirectory($name);
        if (is_dir($directory)) {
            continue;
        }

        $created = $directory;
        while (! is_dir(dirname($created))) {
            $created = dirname($created);
        }

        File::copyDirectory(dirname(__DIR__).'/views/twill/settings/'.$name, $directory);
        register_shutdown_function(static fn () => (new Filesystem)->deleteDirectory($created));
    }

    SettingsServiceProvider::registerGroups();
    $settingsGroup = TwillAppSettings::getGroupForName($group);
    $settingsGroup->boot();

    return $settingsGroup->getSettingsModel()->fresh(['blocks']) ?? throw new RuntimeException("Settings group [{$group}] was not created.");
}

/**
 * Sends the settings form of every group that holds one of the given sections, as Twill does: every
 * section block of the group, with the given values per section. Stops at the first unsuccessful save.
 *
 * @param  array<string, array{content?: array<string, mixed>, medias?: array<string, mixed>, browsers?: array<string, mixed>}>  $sections
 */
function saveSiteSettings(array $sections): TestResponse
{
    $groups = array_unique(array_map(SiteSettingsSchema::groupOf(...), array_keys($sections)));
    $response = null;

    foreach ($groups as $group) {
        $setting = siteSettingsGroup($group);
        $blocks = [];
        foreach ($setting->blocks as $block) {
            $section = (string) $block->getAttribute('editor_name');
            $blocks[] = [
                'id' => $block->getKey(),
                'type' => 'a17-block-appSettings-'.$group.'-'.$section,
                'editor_name' => $section,
                'is_repeater' => false,
                'content' => $sections[$section]['content'] ?? [],
                'medias' => $sections[$section]['medias'] ?? [],
                'browsers' => $sections[$section]['browsers'] ?? [],
                'blocks' => [],
            ];
        }

        $response = test()->twillRequest('PUT', "settings/update/{$setting->id}", [
            'languages' => [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]],
            'blocks' => $blocks,
        ]);
        app(SiteSettings::class)->flush();

        if (! $response->isSuccessful()) {
            break;
        }
    }

    return $response ?? throw new InvalidArgumentException('No sections to save.');
}

/**
 * @return list<array{id: int, endpointType: string}>
 */
function siteSettingsPagePick(Page $page): array
{
    return [['id' => $page->id, 'endpointType' => $page->getMorphClass()]];
}

/**
 * @param  list<string>  $crops
 * @return list<array<string, mixed>>
 */
function siteSettingsMedia(array $crops = ['default'], string $alt = 'Alt text'): array
{
    $media = Media::query()->forceCreate([
        'uuid' => 'test/'.str()->random(8).'.jpg',
        'filename' => 'test.jpg',
        'width' => 1200,
        'height' => 1200,
        'alt_text' => $alt,
        'caption' => '',
    ]);

    return [[
        'id' => $media->id,
        'crops' => collect($crops)->mapWithKeys(static fn (string $crop): array => [$crop => [
            'name' => $crop, 'x' => 0, 'y' => 0, 'width' => 1200, 'height' => 628,
        ]])->all(),
    ]];
}

function siteSettingsPage(string $title, ?string $slug = null): Page
{
    test()->twillRequest('POST', 'pages', [
        'title' => ['en' => $title],
        'slug' => ['en' => $slug ?? str($title)->slug()->toString()],
        'languages' => [['value' => 'en', 'published' => true]],
    ])->assertOk();

    $page = Page::query()->latest('id')->firstOrFail();
    $page->forceFill(['published' => true, 'public' => true])->save();

    return $page->fresh() ?? $page;
}

function siteSettingsUrl(string $group = SiteSettingsSchema::GROUP_SITE): string
{
    return route('twill.app.settings.page', ['group' => $group]);
}

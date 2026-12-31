<?php

namespace Etdv\Wcms\Settings;

/**
 * Group, section and field keys are persisted identifiers; renaming one requires migrating stored values.
 */
final class SiteSettingsSchema
{
    public const GROUP_SITE = 'site';

    /**
     * Twill slugs this key for the folder, stored row and URL; keep all three aligned.
     */
    public const GROUP_METADATA = 'global-metadata';

    public const GROUP_CONTACT = 'contact';

    public const SECTION_IDENTITY = 'identity';

    public const SECTION_SEO = 'seo';

    public const SECTION_CONTACT = 'contact';

    public const SECTION_LEGAL = 'legal';

    public const SECTION_PAGES = 'pages';

    public const SITE_NAME = 'site_name';

    public const TAGLINE = 'tagline';

    public const LOGO = 'site_logo';

    public const FAVICON = 'site_favicon';

    public const TITLE_PATTERN = 'title_pattern';

    public const DEFAULT_DESCRIPTION = 'default_description';

    public const SHARE_IMAGE = 'site_share_image';

    public const DISCOURAGE_INDEXING = 'discourage_indexing';

    public const EMAIL = 'email';

    public const PHONE = 'phone';

    public const ADDRESS = 'address';

    public const OPENING_HOURS = 'opening_hours';

    public const COPYRIGHT = 'copyright';

    public const HOME_PAGE = 'home_page';

    public const NOT_FOUND_PAGE = 'not_found_page';

    /**
     * Groups in registration order, which is their tab order; Twill opens Settings on the first.
     *
     * @var array<string, array{label: string, sections: list<string>}>
     */
    public const GROUPS = [
        self::GROUP_SITE => [
            'label' => 'Site',
            'sections' => [self::SECTION_IDENTITY, self::SECTION_LEGAL, self::SECTION_PAGES],
        ],
        self::GROUP_METADATA => [
            'label' => 'Metadata',
            'sections' => [self::SECTION_SEO],
        ],
        self::GROUP_CONTACT => [
            'label' => 'Contact',
            'sections' => [self::SECTION_CONTACT],
        ],
    ];

    /**
     * Prefix media field names because Twill looks up crops by field name in a shared config map.
     *
     * @var array<string, array<string, list<array{name: string, ratio: float|int, minValues?: array{width: int, height: int}}>>>
     */
    public const CROPS = [
        self::LOGO => [
            'default' => [['name' => 'default', 'ratio' => 0]],
        ],
        self::FAVICON => [
            'square' => [['name' => 'square', 'ratio' => 1, 'minValues' => ['width' => 180, 'height' => 180]]],
        ],
        self::SHARE_IMAGE => [
            'default' => [['name' => 'default', 'ratio' => 1.91, 'minValues' => ['width' => 1200, 'height' => 628]]],
        ],
    ];

    public static function groupOf(string $section): string
    {
        foreach (self::GROUPS as $group => $definition) {
            if (in_array($section, $definition['sections'], true)) {
                return $group;
            }
        }

        throw new \InvalidArgumentException("Unknown site settings section [{$section}].");
    }

    public static function sectionDirectory(string $group): string
    {
        return resource_path('views/twill/settings/'.$group);
    }
}

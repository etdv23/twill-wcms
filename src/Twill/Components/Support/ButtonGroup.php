<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Models\Block as BlockModel;
use A17\Twill\Services\Blocks\Block as RenderedBlock;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;

/**
 * The buttons any block can hold, stored with the `button` repeater. The standalone block is `Blocks\ButtonsGroup`.
 */
final class ButtonGroup
{
    /** Follows the text theme of the surrounding block instead of a theme passed by the consuming block. */
    public const THEME_INHERIT = 'inherit';

    public const LINKABLES_FIELD = 'linkables';

    public const DESTINATIONS = [
        DestinationType::Url->value => 'Custom URL',
        DestinationType::Entity->value => 'Content',
    ];

    public const STYLES = [
        'primary' => 'Filled',
        'secondary' => 'Outline',
        'link' => 'Text',
    ];

    public const DEFAULT_STYLE = 'secondary';

    public const ROUNDED_STYLES = ['primary', 'secondary'];

    public const RADII = Border::RADII + [
        'full' => ['label' => 'Full', 'class' => 'rounded-full'],
    ];

    public const DEFAULT_RADIUS = 'sm';

    public const ICON_POSITIONS = [
        'left' => 'Left',
        'right' => 'Right',
    ];

    /** Every style has the border, visible or not, so that all buttons have the same size. */
    private const BASE_CLASSES = 'inline-flex items-center justify-center gap-2 border-2 px-6 py-2.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2';

    private const STYLE_CLASSES = [
        'dark' => [
            'primary' => 'border-transparent bg-wcms-button-dark text-wcms-button-light hover:bg-wcms-button-dark-hover focus-visible:outline-wcms-button-dark',
            'secondary' => 'border-wcms-button-dark text-wcms-button-dark hover:bg-wcms-button-dark hover:text-wcms-button-light focus-visible:outline-wcms-button-dark',
            'link' => 'border-transparent text-wcms-button-dark underline-offset-4 hover:underline focus-visible:outline-wcms-button-dark',
        ],
        'light' => [
            'primary' => 'border-transparent bg-wcms-button-light text-wcms-button-dark hover:bg-wcms-button-light-hover focus-visible:outline-wcms-button-light',
            'secondary' => 'border-wcms-button-light text-wcms-button-light hover:bg-wcms-button-light hover:text-wcms-button-dark focus-visible:outline-wcms-button-light',
            'link' => 'border-transparent text-wcms-button-light underline-offset-4 hover:underline focus-visible:outline-wcms-button-light',
        ],
        self::THEME_INHERIT => [
            'primary' => 'border-transparent bg-wcms-button-dark text-wcms-button-light hover:bg-wcms-button-dark-hover focus-visible:outline-wcms-button-dark wcms-text-light:bg-wcms-button-light wcms-text-light:text-wcms-button-dark wcms-text-light:hover:bg-wcms-button-light-hover wcms-text-light:focus-visible:outline-wcms-button-light',
            'secondary' => 'border-wcms-button-dark text-wcms-button-dark hover:bg-wcms-button-dark hover:text-wcms-button-light focus-visible:outline-wcms-button-dark wcms-text-light:border-wcms-button-light wcms-text-light:text-wcms-button-light wcms-text-light:hover:bg-wcms-button-light wcms-text-light:hover:text-wcms-button-dark wcms-text-light:focus-visible:outline-wcms-button-light',
            'link' => 'border-transparent text-wcms-button-dark underline-offset-4 hover:underline focus-visible:outline-wcms-button-dark wcms-text-light:text-wcms-button-light wcms-text-light:focus-visible:outline-wcms-button-light',
        ],
    ];

    public static function destination(mixed $value): DestinationType
    {
        return $value === DestinationType::Entity->value ? DestinationType::Entity : DestinationType::Url;
    }

    /**
     * @return array<int, array{label: string, url: string, style: string, radius: string, icon: ?string, iconPosition: string, classes: string, target: ?string, rel: ?string}>
     */
    public static function normalize(iterable $items, string $theme = 'dark', ?string $locale = null): array
    {
        $theme = array_key_exists($theme, self::STYLE_CLASSES) ? $theme : 'dark';
        $locale ??= app()->getLocale();
        $items = is_array($items) ? $items : iterator_to_array($items, false);
        $links = self::contentUrls($items, $locale);
        $buttons = [];

        foreach ($items as $index => $item) {
            $label = trim((string) self::translatedValue($item, 'label', $locale));
            $url = self::linksToContent($item)
                ? $links[$index] ?? ''
                : trim((string) self::translatedValue($item, 'url', $locale));

            if ($label === '' || ! self::isSafeUrl($url)) {
                continue;
            }

            $style = BlockPresentation::choice(self::value($item, 'style'), array_keys(self::STYLES), self::DEFAULT_STYLE);
            $radius = BlockPresentation::choice(self::value($item, 'radius'), array_keys(self::RADII), self::DEFAULT_RADIUS);
            $icon = self::value($item, 'icon_key');
            $newTab = self::booleanValue(self::value($item, 'open_in_new_tab'));

            $buttons[] = [
                'label' => $label,
                'url' => $url,
                'style' => $style,
                'radius' => $radius,
                'icon' => is_string($icon) && $icon !== '' ? $icon : null,
                'iconPosition' => BlockPresentation::choice(self::value($item, 'icon_position'), array_keys(self::ICON_POSITIONS), 'left'),
                'classes' => self::BASE_CLASSES.' '.self::RADII[$radius]['class'].' '.self::STYLE_CLASSES[$theme][$style],
                'target' => $newTab ? '_blank' : null,
                'rel' => $newTab ? 'noopener noreferrer' : null,
            ];
        }

        return $buttons;
    }

    private static function linksToContent(mixed $item): bool
    {
        return self::destination(self::value($item, 'destination_type')) === DestinationType::Entity;
    }

    /**
     * @param  array<array-key, mixed>  $items
     * @return array<array-key, ?string>
     */
    private static function contentUrls(array $items, string $locale): array
    {
        return ButtonLinks::urls(
            array_filter(array_map(self::blockModel(...), array_filter($items, self::linksToContent(...)))),
            $locale,
        );
    }

    private static function translatedValue(mixed $item, string $field, string $locale): mixed
    {
        $block = self::blockModel($item);

        if ($block) {
            return $block->translatedInput($field, $locale);
        }

        $value = is_array($item) ? ($item[$field] ?? null) : null;

        return is_array($value) ? ($value[$locale] ?? null) : $value;
    }

    private static function value(mixed $item, string $field): mixed
    {
        $block = self::blockModel($item);

        return $block ? $block->input($field) : (is_array($item) ? ($item[$field] ?? null) : null);
    }

    private static function blockModel(mixed $item): ?BlockModel
    {
        if ($item instanceof BlockModel) {
            return $item;
        }

        if ($item instanceof RenderedBlock) {
            return $item->block();
        }

        return null;
    }

    private static function booleanValue(mixed $value): bool
    {
        if (is_array($value)) {
            $value = $value[0] ?? false;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    /**
     * Keep publication and rendering on the same URL policy.
     */
    public static function isSafeUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }

        if (! preg_match('/^([a-z][a-z0-9+.-]*):/i', $url, $matches)) {
            return true;
        }

        $scheme = strtolower($matches[1]);
        if (! in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return false;
        }

        return ! in_array($scheme, ['http', 'https'], true) || filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}

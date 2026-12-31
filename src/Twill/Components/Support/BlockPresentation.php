<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Models\Block as BlockModel;
use A17\Twill\Services\Blocks\Block;
use A17\Twill\Services\Blocks\RenderData;
use Illuminate\Support\Collection;

final class BlockPresentation
{
    /**
     * @return array{mode: string, theme: string, style: ?string, hasBackground: bool, hasBackgroundImage: bool}
     */
    public static function background(
        mixed $mode,
        mixed $color,
        mixed $theme,
        mixed $gradientDirection,
        iterable $gradientItems = [],
        ?string $image = null,
    ): array {
        $mode = self::choice($mode, ['none', 'solid', 'gradient', 'image'], 'none');
        $theme = self::choice($theme, ['dark', 'light'], 'dark');
        $style = null;
        $hasBackgroundImage = false;

        if ($mode === 'solid' && is_string($color) && preg_match('/^#[0-9a-f]{6}$/iD', $color)) {
            $style = 'background-color: '.strtoupper($color);
        } elseif ($mode === 'gradient') {
            $gradient = Gradient::normalize(
                $gradientItems,
                is_string($gradientDirection) ? $gradientDirection : 'top-bottom',
            );
            $style = $gradient ? 'background-image: '.$gradient : null;
        } elseif ($mode === 'image') {
            $cssUrl = self::cssUrl($image);

            if ($cssUrl !== null) {
                $style = 'background-image: url('.$cssUrl.')';
                $hasBackgroundImage = true;
            }
        }

        return [
            'mode' => $style === null ? 'none' : $mode,
            'theme' => $theme,
            'style' => $style,
            'hasBackground' => $style !== null,
            'hasBackgroundImage' => $hasBackgroundImage,
        ];
    }

    public static function anchor(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return preg_match('/^[A-Za-z][A-Za-z0-9_:.-]*$/D', $value) ? $value : null;
    }

    /**
     * @return array<int, string>
     */
    public static function additionalClasses(mixed $value): array
    {
        if (! is_string($value)) {
            return [];
        }

        return array_values(array_filter(
            preg_split('/\s+/', trim($value)) ?: [],
            fn (string $class): bool => (bool) preg_match('/^-?[A-Za-z_][A-Za-z0-9_-]*$/D', $class),
        ));
    }

    /**
     * A per-instance element identifier derived from the saved block, so identical requests render
     * identical markup; unsaved blocks fall back to a hash of their editor placement and content.
     */
    public static function instanceId(BlockModel $block, string $prefix): string
    {
        $id = $block->getKey();

        if ($id === null) {
            $id = substr(hash('xxh3', json_encode([
                $block->editor_name,
                $block->position,
                $block->content,
            ]) ?: ''), 0, 12);
        }

        return $prefix.'-'.$id;
    }

    /**
     * Whether rich-text HTML contains readable text: `<p></p>` or `<p>&nbsp;</p>` do not, `0` does.
     */
    public static function hasReadableText(string $html): bool
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $text)) !== '';
    }

    /**
     * @param  array<int, string>  $allowed
     */
    public static function choice(mixed $value, array $allowed, string $default): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * @param  array<array-key, string|array{label: string, ...}>  $choices
     * @return list<array{value: string, label: string}>
     */
    public static function options(array $choices): array
    {
        return array_map(
            fn (int|string $value, string|array $choice): array => [
                'value' => (string) $value,
                'label' => is_array($choice) ? $choice['label'] : $choice,
            ],
            array_keys($choices),
            array_values($choices),
        );
    }

    /**
     * @return Collection<int, Block>
     */
    public static function children(?RenderData $renderData, string $editorName): Collection
    {
        return collect($renderData->children ?? [])
            ->filter(fn ($child) => $child->renderData?->parentEditorName === $editorName)
            ->values();
    }

    private static function cssUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return null;
        }

        return json_encode(trim($url), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: null;
    }
}

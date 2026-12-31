<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class BannerData
{
    public static function prepare(
        array $values,
        iterable $buttonItems = [],
        iterable $gradientItems = [],
        ?array $sideImage = null,
        ?string $backgroundImage = null,
    ): array {
        $preset = BlockPresentation::choice($values['preset'] ?? null, ['banner', 'hero'], 'banner');
        $alignment = BlockPresentation::choice($values['alignment'] ?? null, ['left', 'center', 'right'], 'left');
        $imagePosition = BlockPresentation::choice($values['imagePosition'] ?? null, ['left', 'right'], 'right');
        $heading = BlockPresentation::choice($values['heading'] ?? null, ['h1', 'h2', 'h3'], 'h2');
        $background = BlockPresentation::background(
            mode: $values['backgroundMode'] ?? null,
            color: $values['backgroundColor'] ?? null,
            theme: $values['theme'] ?? null,
            gradientDirection: $values['gradientDirection'] ?? null,
            gradientItems: $gradientItems,
            image: $backgroundImage,
        );
        $theme = $background['theme'];
        $border = Border::prepare($values['border'] ?? []);

        ['surtitle' => $surtitle, 'title' => $title, 'subtitle' => $subtitle, 'description' => $description] = self::text($values);
        $hasDescription = trim(strip_tags($description)) !== '';
        $buttons = ButtonGroup::normalize($buttonItems, $theme, $values['locale'] ?? null);

        $sideImage = self::sideImage($sideImage);
        $anchor = BlockPresentation::anchor($values['anchor'] ?? null);
        $additionalClasses = BlockPresentation::additionalClasses($values['additionalClasses'] ?? null);
        $spacing = Spacing::wrapperClasses($values);

        $sectionClasses = array_filter([
            'wcms-block',
            'wcms-banner',
            'relative',
            'isolate',
            'overflow-hidden',
            $theme === 'light' ? 'text-white wcms-text-light' : 'text-slate-900',
            ...$spacing,
            ...$border['classes'],
            ...$additionalClasses,
        ]);

        $hasRenderableContent = self::hasContent([$surtitle, $title, $subtitle], $hasDescription, $buttons, $sideImage);

        return [
            'shouldRender' => $hasRenderableContent || $background['hasBackground'],
            'surtitle' => $surtitle,
            'title' => $title,
            'subtitle' => $subtitle,
            'description' => $description,
            'hasDescription' => $hasDescription,
            'buttons' => $buttons,
            'sideImage' => $sideImage,
            'hasSideImage' => $sideImage !== null,
            'heading' => $heading,
            'anchor' => $anchor,
            'sectionClasses' => implode(' ', $sectionClasses),
            ...self::layoutClasses($sideImage !== null, $alignment, $imagePosition),
            ...self::presetClasses($preset),
            'backgroundStyle' => $background['style'],
            'sectionStyle' => $border['style'],
            'hasBackground' => $background['hasBackground'],
            'hasBackgroundImage' => $background['hasBackgroundImage'],
            'theme' => $theme,
            'preset' => $preset,
            'alignment' => $alignment,
            'imagePosition' => $imagePosition,
            'backgroundMode' => $background['mode'],
        ];
    }

    /**
     * @return array{surtitle: string, title: string, subtitle: string, description: string}
     */
    private static function text(array $values): array
    {
        return array_map(
            fn (string $key): string => is_string($values[$key] ?? null) ? trim($values[$key]) : '',
            ['surtitle' => 'surtitle', 'title' => 'title', 'subtitle' => 'subtitle', 'description' => 'description'],
        );
    }

    /**
     * @param  array<int, string>  $texts
     */
    private static function hasContent(array $texts, bool $hasDescription, array $buttons, ?array $sideImage): bool
    {
        return array_filter($texts, fn (string $text): bool => $text !== '') !== []
            || $hasDescription
            || $buttons !== []
            || $sideImage !== null;
    }

    /**
     * @return array{layoutClasses: string, contentClasses: string, imageClasses: string}
     */
    private static function layoutClasses(bool $hasSideImage, string $alignment, string $imagePosition): array
    {
        $alignmentClasses = [
            'left' => 'items-start text-left',
            'center' => 'items-center text-center',
            'right' => 'items-end text-right',
        ];
        $imageFirst = $imagePosition === 'left';

        return [
            'layoutClasses' => $hasSideImage ? 'grid grid-cols-1 items-center gap-8 md:grid-cols-2' : 'block',
            'contentClasses' => implode(' ', [
                'flex flex-col gap-4',
                $alignmentClasses[$alignment],
                $hasSideImage && $imageFirst ? 'md:order-last' : 'md:order-first',
            ]),
            'imageClasses' => implode(' ', [
                'block h-auto w-full max-w-full object-cover',
                $imageFirst ? 'md:order-first' : 'md:order-last',
            ]),
        ];
    }

    /**
     * @return array{containerClasses: string, titleClasses: string, subtitleClasses: string, presetClasses: string}
     */
    private static function presetClasses(string $preset): array
    {
        if ($preset === 'hero') {
            return [
                'containerClasses' => 'relative z-10 mx-auto flex min-h-96 max-w-7xl items-center',
                'titleClasses' => 'text-4xl font-bold tracking-tight md:text-6xl',
                'subtitleClasses' => 'text-xl md:text-2xl',
                'presetClasses' => 'min-h-96',
            ];
        }

        return [
            'containerClasses' => 'relative z-10 mx-auto max-w-7xl',
            'titleClasses' => 'text-2xl font-bold tracking-tight md:text-3xl',
            'subtitleClasses' => 'text-lg',
            'presetClasses' => '',
        ];
    }

    private static function sideImage(?array $image): ?array
    {
        $source = $image['source'] ?? null;

        if (! is_string($source) || trim($source) === '' || preg_match('/[\x00-\x1F\x7F]/', $source)) {
            return null;
        }

        return [
            'source' => trim($source),
            'alt' => is_string($image['alt'] ?? null) ? trim($image['alt']) : '',
        ];
    }
}

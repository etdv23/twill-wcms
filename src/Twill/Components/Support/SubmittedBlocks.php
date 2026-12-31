<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Facades\TwillBlocks;

final class SubmittedBlocks
{
    /**
     * Calls back for every submitted block of the given name, at any nesting depth. Child lists whose key
     * contains `|` are skipped, because Twill submits them again under their own block.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  callable(array<string, mixed>): void  $callback
     */
    public static function each(array $blocks, string $name, callable $callback): void
    {
        self::map($blocks, $name, static function (array $block) use ($callback): array {
            $callback($block);

            return $block;
        });
    }

    /**
     * Transforms the canonical blocks, discarding duplicate child lists ignored by Twill on save.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  callable(array<string, mixed>): array<string, mixed>  $transform
     * @return array<int, array<string, mixed>>
     */
    public static function map(array $blocks, string $name, callable $transform): array
    {
        $component = TwillBlocks::findByName($name)?->component;

        return $component === null ? $blocks : self::mapNested($blocks, $component, $transform);
    }

    /**
     * The locales a submission publishes. As in Twill's HandleTranslations, that is the first locale
     * when the submission marks none as published.
     *
     * @param  array<string, mixed>  $fields
     * @return list<string>
     */
    public static function publishedLocales(array $fields): array
    {
        $submitted = collect($fields['languages'] ?? [])
            ->mapWithKeys(fn (array $language): array => [$language['value'] => (bool) ($language['published'] ?? false)]);
        $locales = getLocales();
        $first = $submitted->contains(true) ? null : $locales[0];

        return array_values(array_filter(
            $locales,
            fn (string $locale): bool => $locale === $first || ($submitted[$locale] ?? $fields[$locale]['active'] ?? false),
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  callable(array<string, mixed>): array<string, mixed>  $transform
     * @return array<int, array<string, mixed>>
     */
    private static function mapNested(array $blocks, string $component, callable $transform): array
    {
        foreach ($blocks as &$block) {
            if (($block['type'] ?? null) === $component) {
                $block = $transform($block);
            }

            foreach ($block['blocks'] ?? [] as $editor => $children) {
                if (str_contains((string) $editor, '|')) {
                    unset($block['blocks'][$editor]);
                } else {
                    $block['blocks'][$editor] = self::mapNested($children, $component, $transform);
                }
            }
        }

        return $blocks;
    }
}

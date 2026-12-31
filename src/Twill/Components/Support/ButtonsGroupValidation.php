<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Models\Block;
use A17\Twill\Models\Contracts\TwillModelContract;
use Etdv\Wcms\Icons\IconRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Illuminate\Validation\ValidationException;

/**
 * Checks limits and icons on every save, and complete Buttons Groups on publication. A Banner's buttons
 * may be incomplete when it is published, so only their icons are checked.
 */
final class ButtonsGroupValidation
{
    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public static function validateSubmission(array $blocks): void
    {
        SubmittedBlocks::each($blocks, 'buttons-group', static function (array $block): void {
            if (count($block['blocks'][ButtonsGroupData::BUTTONS_FIELD] ?? []) > ButtonsGroupData::MAX_BUTTONS) {
                self::fail('blocks', 'Buttons Group: add at most '.ButtonsGroupData::MAX_BUTTONS.' buttons.');
            }
        });

        SubmittedBlocks::each($blocks, 'button', static function (array $button): void {
            $icon = $button['content']['icon_key'] ?? null;

            if (filled($icon) && ! (is_string($icon) && app(IconRegistry::class)->contains($icon))) {
                self::fail(self::key($button['id'] ?? '', 'icon_key'), 'Select a registered icon.');
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  iterable<string>  $locales
     */
    public static function validatePublicationSubmission(array $blocks, iterable $locales): void
    {
        SubmittedBlocks::each($blocks, 'buttons-group', static function (array $block) use ($locales): void {
            $buttons = array_values($block['blocks'][ButtonsGroupData::BUTTONS_FIELD] ?? []);
            self::requireButtons(count($buttons));

            foreach ($buttons as $index => $button) {
                self::requireComplete(
                    $button['id'] ?? '',
                    $index + 1,
                    (array) ($button['content'] ?? []),
                    ($button['browsers'][ButtonGroup::LINKABLES_FIELD] ?? []) !== [],
                    $locales,
                );
            }
        });
    }

    public static function validatePublication(TwillModelContract $model): void
    {
        /** @var iterable<Block> $groups */
        $groups = $model->blocks()->where('type', 'buttons-group')->with('children')->get();
        $locales = null;

        foreach ($groups as $group) {
            $locales ??= $model->translations()->where('active', true)->pluck('locale');
            /** @var list<Block> $buttons */
            $buttons = $group->children->where('child_key', ButtonsGroupData::BUTTONS_FIELD)->values()->all();
            $targets = ButtonLinks::targets($buttons);
            self::requireButtons(count($buttons));

            foreach ($buttons as $index => $button) {
                self::requireComplete($button->getKey(), $index + 1, (array) $button->content, isset($targets[$index]), $locales);
            }
        }
    }

    private static function requireButtons(int $count): void
    {
        if ($count === 0) {
            self::fail('blocks', 'Buttons Group: add at least one button before publishing.');
        }
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  iterable<string>  $locales
     */
    private static function requireComplete(int|string $id, int $number, array $content, bool $hasContent, iterable $locales): void
    {
        $linksToContent = ButtonGroup::destination($content['destination_type'] ?? null) === DestinationType::Entity;

        if ($linksToContent && ! $hasContent) {
            self::fail(self::key($id, ButtonGroup::LINKABLES_FIELD), "Button $number: select content before publishing.");
        }

        foreach ($locales as $locale) {
            if (self::text($content, 'label', $locale) === '') {
                self::failInEveryLocale($id, 'label', "Button $number: enter a label ($locale).");
            }

            if (! $linksToContent && ! ButtonGroup::isSafeUrl(self::text($content, 'url', $locale))) {
                self::failInEveryLocale($id, 'url', "Button $number: enter a relative path, fragment, http(s), mailto:, or tel: link ($locale).");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private static function text(array $content, string $field, string $locale): string
    {
        $value = $content[$field][$locale] ?? null;

        return is_string($value) ? trim($value) : '';
    }

    private static function key(int|string $id, string $field): string
    {
        return "blocks[$id][$field]";
    }

    /**
     * Shows the message on a translated field whichever locale the editor is viewing, since the form shows
     * one locale at a time. Twill's input frame looks up the errors of translated fields under these keys.
     */
    private static function failInEveryLocale(int|string $id, string $field, string $message): never
    {
        throw ValidationException::withMessages(array_fill_keys(
            array_map(fn (string $locale): string => "blocks.{$id}[$field][$locale]", getLocales()),
            $message,
        ));
    }

    private static function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}

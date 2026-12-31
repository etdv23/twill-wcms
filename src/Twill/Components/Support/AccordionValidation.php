<?php

namespace Etdv\Wcms\Twill\Components\Support;

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Contracts\TwillModelContract;
use Illuminate\Validation\ValidationException;

final class AccordionValidation
{
    public static function validatePublication(TwillModelContract $page): void
    {
        $accordions = $page->blocks()->where('type', 'accordion')->with('children')->get();
        if ($accordions->isEmpty()) {
            return;
        }
        $locales = $page->translations()->where('active', true)->pluck('locale');
        foreach ($accordions as $accordion) {
            $items = $accordion->children;
            if ($items->count() < 1 || $items->count() > 12) {
                throw ValidationException::withMessages(['blocks' => 'An Accordion requires 1–12 items.']);
            }
            foreach ($items as $index => $item) {
                self::validateItemContent(
                    $item->content,
                    $locales,
                    'Accordion item '.($index + 1),
                    (string) $item->id,
                );
            }
        }
    }

    public static function validateSubmission(array $blocks): void
    {
        $accordion = TwillBlocks::findByName('accordion')->component;
        $item = TwillBlocks::findByName('accordion_item')->component;

        $visit = function (array $block, bool $isItem = false) use (&$visit, $accordion, $item): void {
            $type = $block['type'] ?? null;
            $children = $block['blocks'] ?? [];
            $children = array_filter(
                $children,
                fn (string $key): bool => ! str_contains($key, '|'),
                ARRAY_FILTER_USE_KEY,
            );
            if (($type === $item) !== $isItem || ($isItem && ! ($block['is_repeater'] ?? true))) {
                throw ValidationException::withMessages(['blocks' => 'Accordion items belong only in the Accordion item list.']);
            }
            if ($isItem && $children !== []) {
                throw ValidationException::withMessages(['blocks' => 'Accordion items do not allow nested blocks.']);
            }
            if ($type === $accordion) {
                $items = $children['accordion_items'] ?? [];
                if (! is_array($items) || count($items) > 12) {
                    throw ValidationException::withMessages(['blocks' => 'An Accordion allows at most 12 items in a draft.']);
                }
            }
            foreach ($children as $key => $siblings) {
                if ($type === $accordion && $key !== 'accordion_items') {
                    throw ValidationException::withMessages(['blocks' => 'Unexpected Accordion child list.']);
                }
                foreach ($siblings as $child) {
                    $visit($child, $type === $accordion);
                }
            }
        };
        foreach ($blocks as $block) {
            $visit($block);
        }
    }

    /**
     * @param  list<string>  $locales
     */
    public static function validatePublicationSubmission(array $blocks, array $locales): void
    {
        SubmittedBlocks::each($blocks, 'accordion', static function (array $block) use ($locales): void {
            $items = $block['blocks']['accordion_items'] ?? [];
            if (! is_array($items) || count($items) < 1 || count($items) > 12) {
                throw ValidationException::withMessages(['blocks' => 'An Accordion requires 1–12 items.']);
            }

            foreach ($items as $index => $item) {
                self::validateItemContent(
                    $item['content'] ?? [],
                    $locales,
                    'Accordion item '.($index + 1),
                    (string) ($item['id'] ?? $index),
                );
            }
        });
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  iterable<string>  $locales
     */
    private static function validateItemContent(array $content, iterable $locales, string $label, string $fieldId): void
    {
        foreach ($locales as $locale) {
            $title = $content['accordion_item_title'][$locale] ?? null;
            if (! is_string($title) || preg_match('/\S/u', $title) !== 1) {
                throw ValidationException::withMessages(["blocks[$fieldId][accordion_item_title][$locale]" => "$label: enter a title ($locale)."]);
            }

            $itemContent = $content['accordion_item_content'][$locale] ?? null;
            if (! self::hasReadableText($itemContent)) {
                throw ValidationException::withMessages(["blocks[$fieldId][accordion_item_content][$locale]" => "$label: enter content ($locale)."]);
            }
        }
    }

    private static function hasReadableText(mixed $content): bool
    {
        if (! is_string($content)) {
            return false;
        }

        $text = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\p{C}\p{Z}\s]+/u', '', $text) !== '';
    }
}

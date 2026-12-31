<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class RichTextBlockContent
{
    /**
     * Sanitize submitted translations before Twill creates blocks or revision payloads.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public static function sanitizeSubmission(array $fields): array
    {
        if (isset($fields['blocks']) && is_array($fields['blocks'])) {
            $fields['blocks'] = self::sanitizeBlocks($fields['blocks']);
        }

        return $fields;
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function sanitizeBlocks(array $blocks): array
    {
        $sanitizer = app(RichTextSanitizer::class);

        return SubmittedBlocks::map($blocks, 'text', static function (array $block) use ($sanitizer): array {
            $translations = $block['content']['richtext_text'] ?? null;
            if (is_array($translations)) {
                $block['content']['richtext_text'] = $sanitizer->sanitizeTranslations($translations);
            }

            return $block;
        });
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\Support;

use Illuminate\Validation\ValidationException;

final class EmbedBlockSubmission
{
    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public static function normalize(array $fields): array
    {
        if (isset($fields['blocks']) && is_array($fields['blocks'])) {
            $errors = [];
            $fields['blocks'] = SubmittedBlocks::map(
                $fields['blocks'],
                'embed',
                static function (array $block) use (&$errors): array {
                    return self::normalizeBlock($block, $errors);
                },
            );
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, string>  $errors
     * @return array<string, mixed>
     */
    private static function normalizeBlock(array $block, array &$errors): array
    {
        $id = $block['id'] ?? '';
        $field = EmbedSnippet::FIELD;
        $translations = $block['content'][$field] ?? null;
        if ($translations === null) {
            return $block;
        }
        if (! is_array($translations)) {
            $errors["blocks[$id][$field]"] = 'Embed code must be supplied per locale.';

            return $block;
        }

        foreach ($translations as $locale => $code) {
            if ($code === null || (is_string($code) && trim($code) === '')) {
                $block['content'][$field][$locale] = '';
            } elseif (($embed = EmbedSnippet::parse($code)) !== null) {
                $block['content'][$field][$locale] = $embed->code;
            } else {
                $errors["blocks.{$id}[$field][$locale]"] = 'Paste one valid iframe or an approved provider script snippet.';
                $errors["blocks.$locale"] = 'Failed';
            }
        }

        return $block;
    }
}

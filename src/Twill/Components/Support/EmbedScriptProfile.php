<?php

namespace Etdv\Wcms\Twill\Components\Support;

use DOMElement;

final class EmbedScriptProfile
{
    /** @param list<DOMElement> $elements */
    public static function parse(array $elements): ?EmbedSnippet
    {
        if (count($elements) < 1 || count($elements) > 2) {
            return null;
        }

        $script = array_pop($elements);
        if ($script->tagName !== 'script' || trim($script->textContent) !== '') {
            return null;
        }

        foreach ($script->attributes as $attribute) {
            if ($attribute->name === 'type' && strtolower(trim($attribute->value)) === 'text/javascript') {
                continue;
            }
            if (! in_array($attribute->name, ['src', 'async', 'defer'], true)) {
                return null;
            }
        }

        $source = $script->getAttribute('src');
        $profiles = config('twill-wcms.embed.script_providers', []);
        $profile = is_array($profiles) ? ($profiles[$source] ?? null) : null;
        if (! is_array($profile) || IframePolicy::source($source) === null
            || ! preg_match('~\Ahttps://[a-z0-9.-]+(?::[0-9]+)?/[A-Za-z0-9._\~/%+@-]+\z~D', $source)) {
            return null;
        }

        $companion = self::companion($elements[0] ?? null, $profile['companion'] ?? null);
        if ($companion === null) {
            return null;
        }

        $code = $companion.'<script'.EmbedSnippet::attributes(['src' => $source, 'defer' => '']).'></script>';
        $policy = self::policy($source, $profile['resources'] ?? []);
        $document = '<!doctype html><html><head><meta charset="utf-8"><meta name="referrer" content="no-referrer">'
            .'<meta'.EmbedSnippet::attributes(['http-equiv' => 'Content-Security-Policy', 'content' => $policy]).'>'
            .'</head><body>'.$code.'</body></html>';

        return new EmbedSnippet($code, [
            'srcdoc' => $document,
            'title' => is_string($profile['title'] ?? null) ? $profile['title'] : 'Embedded content',
            'width' => '560',
            'height' => '315',
            'sandbox' => 'allow-scripts',
            'loading' => 'lazy',
            'referrerpolicy' => 'no-referrer',
            'style' => IframePolicy::STYLE,
        ]);
    }

    private static function companion(?DOMElement $element, mixed $schema): ?string
    {
        if ($schema === null) {
            return $element === null ? '' : null;
        }

        if (! is_array($schema) || $element === null || $element->childNodes->length !== 0
            || ! in_array($element->tagName, ['div', 'blockquote'], true)
            || $element->tagName !== ($schema['tag'] ?? null)) {
            return null;
        }

        $rules = $schema['attributes'] ?? [];
        if (! is_array($rules) || $element->attributes->length !== count($rules)) {
            return null;
        }

        $attributes = [];
        foreach ($rules as $name => $pattern) {
            if (! is_string($name) || ! preg_match('/\A(?:class|id|data-[a-z0-9-]+)\z/D', $name)
                || ! is_string($pattern) || ! $element->hasAttribute($name)) {
                return null;
            }

            $value = $element->getAttribute($name);
            if (preg_match($pattern, $value, $match) !== 1 || $match[0] !== $value) {
                return null;
            }
            $attributes[$name] = $value;
        }

        return '<'.$element->tagName.EmbedSnippet::attributes($attributes).'></'.$element->tagName.'>';
    }

    private static function policy(string $scriptSource, mixed $resources): string
    {
        $policy = ["default-src 'none'", "base-uri 'none'", "form-action 'none'", 'script-src '.$scriptSource];
        if (! is_array($resources)) {
            return implode('; ', $policy);
        }

        foreach (['img-src', 'style-src', 'connect-src', 'frame-src', 'font-src', 'media-src'] as $directive) {
            $origins = $resources[$directive] ?? [];
            if (is_array($origins)) {
                $origins = array_filter($origins, static fn (mixed $origin): bool => is_string($origin)
                    && preg_match('~\Ahttps://[a-z0-9.-]+(?::[0-9]+)?\z~iD', $origin) === 1);
                if ($origins !== []) {
                    $policy[] = $directive.' '.implode(' ', $origins);
                }
            }
        }

        return implode('; ', $policy);
    }
}

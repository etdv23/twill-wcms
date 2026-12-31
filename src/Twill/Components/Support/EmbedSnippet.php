<?php

namespace Etdv\Wcms\Twill\Components\Support;

use DOMDocument;
use DOMElement;
use DOMText;

final class EmbedSnippet
{
    public const FIELD = 'embed_code';

    /** @param array<string, string> $frame */
    public function __construct(public readonly string $code, public readonly array $frame) {}

    public static function parse(mixed $input): ?self
    {
        if (! is_string($input) || strlen($input) > 16_384 || ! mb_check_encoding($input, 'UTF-8')) {
            return null;
        }

        $input = trim($input);
        $elements = self::elements($input);
        if ($elements === null) {
            return null;
        }

        if (count($elements) === 1 && $elements[0]->tagName === 'iframe') {
            $iframe = $elements[0];
            $source = IframePolicy::source($iframe->getAttribute('src'));
            $child = $iframe->firstChild;
            if ($source === null || $iframe->hasAttribute('srcdoc')
                || ($child !== null && ! ($child instanceof DOMText && trim($child->data) === '' && $child->nextSibling === null))) {
                return null;
            }

            $attributes = [
                'src' => $source,
                'title' => IframePolicy::title($iframe->getAttribute('title')) ?? 'Embedded content',
                'width' => IframePolicy::dimension($iframe->getAttribute('width')) ?? '560',
                'height' => IframePolicy::dimension($iframe->getAttribute('height')) ?? '315',
            ];

            return new self(
                '<iframe'.self::attributes($attributes).'></iframe>',
                $attributes + IframePolicy::presentation() + ['sandbox' => IframePolicy::sandbox($source)],
            );
        }

        return EmbedScriptProfile::parse($elements);
    }

    /** @return list<DOMElement>|null */
    private static function elements(string $input): ?array
    {
        if (! preg_match('/^<(?:iframe|script|div|blockquote)(?=[\s>])/i', $input)
            || ! preg_match('~</(?:iframe|script|div|blockquote)\s*>$~iD', $input)
            || str_contains($input, "\0")) {
            return null;
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $loaded = $document->loadHTML(
                '<!doctype html><html><head><meta charset="utf-8"></head><body><div id="wcms-embed">'.$input.'</div></body></html>',
                LIBXML_NONET,
            );
            if (! $loaded || libxml_get_last_error() !== false) {
                return null;
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $wrapper = $document->getElementById('wcms-embed');
        $body = $document->getElementsByTagName('body')->item(0);
        if ($wrapper === null || $body === null || $wrapper->parentNode !== $body || $body->childNodes->length !== 1) {
            return null;
        }

        $elements = [];
        foreach ($wrapper->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            } elseif (! ($node instanceof DOMText && trim($node->data) === '')) {
                return null;
            }
        }

        return $elements;
    }

    /** @param array<string, string> $attributes */
    public static function attributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            $html .= ' '.$name.'="'.htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
        }

        return $html;
    }
}

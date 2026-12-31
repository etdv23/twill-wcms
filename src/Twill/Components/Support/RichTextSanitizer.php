<?php

namespace Etdv\Wcms\Twill\Components\Support;

use DOMDocument;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\UrlAttributeSanitizer;

/**
 * Restricts rich-text HTML to what the enhanced editor produces, so stored
 * content cannot carry scripts, event handlers or unsafe URLs into previews or sites.
 */
class RichTextSanitizer
{
    private const ALIGNABLE = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div'];

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = new HtmlSanitizerConfig;

        // Replace the default URL sanitizer (removal compares instances, so find the configured one).
        foreach ($config->getAttributeSanitizers() as $attributeSanitizer) {
            if ($attributeSanitizer instanceof UrlAttributeSanitizer) {
                $config = $config->withoutAttributeSanitizer($attributeSanitizer);
            }
        }

        $config = $config
            ->withMaxInputLength(-1)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new RichTextUrlAttributeSanitizer)
            ->withAttributeSanitizer(new RichTextIframeAttributeSanitizer)
            ->withAttributeSanitizer(new RichTextStyleAttributeSanitizer)
            ->allowElement('a', ['href', 'target', 'rel'])
            ->allowElement('img', ['src', 'alt', 'style', 'width', 'height'])
            ->allowElement('div', ['data-wcms-image', 'data-wcms-iframe', 'class', 'style'])
            ->allowElement('iframe', ['src', 'title', 'width', 'height']);

        foreach (IframePolicy::presentation() as $attribute => $value) {
            $config = $config->forceAttribute('iframe', $attribute, $value);
        }

        foreach (['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p'] as $element) {
            $config = $config->allowElement($element, ['style']);
        }

        foreach (['strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'blockquote', 'ol', 'ul', 'li', 'hr', 'br', 'code', 'pre', 'sub', 'sup'] as $element) {
            $config = $config->allowElement($element);
        }

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        // Symfony escapes attribute values before serialization. Match whole attributes
        // in that output so invalid frames and any iframe fallback content are discarded.
        return preg_replace_callback('/(<iframe\b[^>]*)>.*?<\/iframe>/s', static function (array $match): string {
            preg_match_all('/ ([a-z]+)(?:="([^"]*)")?/', $match[1], $attributes, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
            $src = array_column($attributes, 2, 1)['src'] ?? null;
            if ($src === null) {
                return '';
            }

            return $match[1].' sandbox="'.IframePolicy::sandbox($src).'"></iframe>';
        }, $this->sanitizer->sanitize($html)) ?? '';
    }

    /**
     * @param  array<string, mixed>  $translations
     * @return array<string, mixed>
     */
    public function sanitizeTranslations(array $translations): array
    {
        foreach ($translations as $locale => $html) {
            if (is_string($html)) {
                $translations[$locale] = $this->sanitize($html);
            }
        }

        return $translations;
    }

    /**
     * Whether sanitizing removes or alters content, ignoring serialization-only
     * differences such as `attr=""` versus `attr` or `<img>` versus `<img />`.
     */
    public function changes(?string $html): bool
    {
        return self::normalized($html) !== self::normalized($this->sanitize($html));
    }

    private static function normalized(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR);

        return str_replace('=""', '', (string) $document->saveHTML($document->getElementsByTagName('body')->item(0)));
    }

    /**
     * @return list<string>
     */
    public static function alignableElements(): array
    {
        return self::ALIGNABLE;
    }
}

<?php

namespace Etdv\Wcms\Twill\Components\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\UrlAttributeSanitizer;

/**
 * Applies Symfony's URL policy, but keeps in-page fragments such as Twill's
 * `#twillInternalLink::Model#id` links, which the editor stores for internal content.
 *
 * @internal
 */
final class RichTextUrlAttributeSanitizer implements AttributeSanitizerInterface
{
    private UrlAttributeSanitizer $urls;

    public function __construct()
    {
        $this->urls = new UrlAttributeSanitizer;
    }

    public function getSupportedElements(): ?array
    {
        return $this->urls->getSupportedElements();
    }

    public function getSupportedAttributes(): ?array
    {
        return $this->urls->getSupportedAttributes();
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($element === 'a' && $attribute === 'href' && str_starts_with($value, '#')) {
            return preg_match('/[\x00-\x20\x7F]/', $value) === 1 ? null : $value;
        }

        if ($element === 'iframe' && $attribute === 'src') {
            $value = IframePolicy::source($value);
            if ($value === null) {
                return null;
            }
        }

        return $this->urls->sanitizeAttribute($element, $attribute, $value, $config);
    }
}

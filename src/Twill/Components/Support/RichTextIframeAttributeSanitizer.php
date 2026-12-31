<?php

namespace Etdv\Wcms\Twill\Components\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Checks the dimensions and title carried over from the original embed.
 *
 * @internal
 */
final class RichTextIframeAttributeSanitizer implements AttributeSanitizerInterface
{
    public function getSupportedElements(): array
    {
        return ['iframe'];
    }

    public function getSupportedAttributes(): array
    {
        return ['title', 'width', 'height'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return $attribute === 'title' ? IframePolicy::title($value) : IframePolicy::dimension($value);
    }
}

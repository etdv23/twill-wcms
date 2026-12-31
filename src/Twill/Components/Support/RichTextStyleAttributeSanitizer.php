<?php

namespace Etdv\Wcms\Twill\Components\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Keeps only the inline styles the editor writes: text alignment on blocks and
 * image wrappers, and pixel sizing on inline images. Values that are entirely
 * allowed are kept verbatim so editor output round-trips unchanged.
 *
 * @internal
 */
final class RichTextStyleAttributeSanitizer implements AttributeSanitizerInterface
{
    public function getSupportedElements(): array
    {
        return [...RichTextSanitizer::alignableElements(), 'img'];
    }

    public function getSupportedAttributes(): array
    {
        return ['style', 'class', 'width', 'height'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return match ($attribute) {
            'class' => $element === 'div' && trim($value) === 'wcms-inline-image' ? $value : null,
            'width', 'height' => preg_match('/^[1-9][0-9]{0,4}$/D', trim($value)) === 1 ? trim($value) : null,
            default => $this->style($element, $value),
        };
    }

    private function style(string $element, string $value): ?string
    {
        $declarations = array_filter(array_map('trim', explode(';', $value)), static fn (string $part): bool => $part !== '');
        $allowed = array_filter($declarations, fn (string $declaration): bool => $this->allows($element, $declaration));

        if ($allowed === []) {
            return null;
        }

        return count($allowed) === count($declarations) ? $value : implode('; ', $allowed).';';
    }

    private function allows(string $element, string $declaration): bool
    {
        [$property, $propertyValue] = array_map(
            static fn (string $part): string => strtolower(trim($part)),
            explode(':', $declaration, 2) + [1 => ''],
        );
        $pixels = '/^[1-9][0-9]{0,4}px$/D';

        if ($element !== 'img') {
            return $property === 'text-align' && in_array($propertyValue, ['left', 'center', 'right', 'justify'], true);
        }

        return match ($property) {
            'max-width' => $propertyValue === '100%',
            'display' => $propertyValue === 'inline-block',
            'height' => $propertyValue === 'auto' || preg_match($pixels, $propertyValue) === 1,
            'width' => preg_match($pixels, $propertyValue) === 1,
            default => false,
        };
    }
}

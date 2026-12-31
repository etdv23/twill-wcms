<?php

namespace Etdv\Wcms\Twill\Templates;

use Illuminate\Support\Str;

/**
 * Resolve template keys against one module's list so Page and Post overrides stay independent.
 */
final class ContentTemplates
{
    public const DEFAULT_KEY = 'default';

    public const MAX_KEY_LENGTH = 64;

    /**
     * @param  array<string, ContentTemplate>  $templates
     */
    private function __construct(private readonly array $templates) {}

    public static function for(string $module): self
    {
        $configured = config("twill-wcms.{$module}.templates", []);

        return self::fromDefinitions(is_array($configured) ? $configured : []);
    }

    /**
     * @param  array<array-key, mixed>  $definitions
     */
    public static function fromDefinitions(array $definitions): self
    {
        $templates = [];

        foreach ($definitions as $key => $definition) {
            if (! is_string($key) || ! self::isValidKey($key) || ! is_array($definition)) {
                continue;
            }

            $templates[$key] = self::makeTemplate($key, $definition);
        }

        if (! isset($templates[self::DEFAULT_KEY])) {
            $templates = [self::DEFAULT_KEY => self::makeTemplate(self::DEFAULT_KEY, [])] + $templates;
        }

        return new self($templates);
    }

    /**
     * @return array<string, ContentTemplate>
     */
    public function all(): array
    {
        return $this->templates;
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->templates);
    }

    public function has(?string $key): bool
    {
        return $key !== null && isset($this->templates[$key]);
    }

    /**
     * Returns the template for a stored key, or `default` when the key is not in this list.
     */
    public function find(?string $key): ContentTemplate
    {
        return $key !== null && isset($this->templates[$key])
            ? $this->templates[$key]
            : $this->templates[self::DEFAULT_KEY];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function selectOptions(): array
    {
        return array_values(array_map(
            static fn (ContentTemplate $template): array => ['value' => $template->key, 'label' => $template->label],
            $this->templates,
        ));
    }

    private static function isValidKey(string $key): bool
    {
        return strlen($key) <= self::MAX_KEY_LENGTH && preg_match('/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $key) === 1;
    }

    /**
     * @param  array<array-key, mixed>  $definition
     */
    private static function makeTemplate(string $key, array $definition): ContentTemplate
    {
        $label = $definition['label'] ?? null;

        return new ContentTemplate(
            key: $key,
            label: is_string($label) && trim($label) !== '' ? $label : Str::headline($key),
            contained: self::flag($definition, 'contained'),
            header: self::flag($definition, 'header'),
            footer: self::flag($definition, 'footer'),
        );
    }

    /**
     * Reads a presentation flag, treating a missing or unreadable value as `true`.
     *
     * @param  array<array-key, mixed>  $definition
     */
    private static function flag(array $definition, string $name): bool
    {
        if (! array_key_exists($name, $definition)) {
            return true;
        }

        return filter_var($definition[$name], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
    }
}

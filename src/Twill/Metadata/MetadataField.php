<?php

namespace Etdv\Wcms\Twill\Metadata;

use InvalidArgumentException;

/**
 * A declaration handles storage and validation. Custom admin fields must use the same key and translation mode.
 */
final class MetadataField
{
    public const TYPES = ['string', 'integer', 'float', 'boolean', 'array'];

    private const TYPE_RULES = [
        'string' => 'string',
        'integer' => 'integer',
        'float' => 'numeric',
        'boolean' => 'boolean',
        'array' => 'array',
    ];

    /**
     * @param  list<mixed>  $rules
     */
    private function __construct(
        public readonly string $key,
        public readonly bool $translated,
        public readonly string $type = 'string',
        public readonly array $rules = [],
    ) {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException(sprintf(
                'Metadata key [%s] has unknown type [%s]; use one of: %s.',
                $key,
                $type,
                implode(', ', self::TYPES),
            ));
        }
    }

    public static function translated(string $key): self
    {
        return new self($key, true);
    }

    public static function untranslated(string $key): self
    {
        return new self($key, false);
    }

    /**
     * @param  array<array-key, mixed>  $definition
     */
    public static function fromConfig(string $key, array $definition): self
    {
        $rules = $definition['rules'] ?? [];

        return new self(
            $key,
            (bool) ($definition['translated'] ?? false),
            is_string($definition['type'] ?? null) ? $definition['type'] : 'string',
            is_array($rules) ? array_values($rules) : [$rules],
        );
    }

    public function type(string $type): self
    {
        return new self($this->key, $this->translated, $type, $this->rules);
    }

    /**
     * Validation rules applied to each submitted value, after the rule implied by the type.
     *
     * @param  list<mixed>  $rules
     */
    public function rules(array $rules): self
    {
        return new self($this->key, $this->translated, $this->type, array_values($rules));
    }

    /**
     * @return list<mixed>
     */
    public function valueRules(): array
    {
        return ['nullable', self::TYPE_RULES[$this->type], ...$this->rules];
    }

    /**
     * Converts a submitted value to the text stored in `meta_value`; empty values are stored as null.
     */
    public function toStorage(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        return match ($this->type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'integer' => (string) (int) $value,
            'float' => (string) (float) $value,
            'array' => json_encode($value, JSON_THROW_ON_ERROR),
            default => is_scalar($value) ? (string) $value : json_encode($value, JSON_THROW_ON_ERROR),
        };
    }

    public function fromStorage(?string $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($this->type) {
            'boolean' => $value === '1',
            'integer' => (int) $value,
            'float' => (float) $value,
            'array' => json_decode($value, true),
            default => $value,
        };
    }
}
